<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\Response;
use App\Core\Session;
use App\Services\Audit;
use App\Tools\Paye\RateSet;
use App\Tools\ToolData;
use App\Tools\ToolDataForm;

/** Admin → Tools & rates: edit the free tools' rates and listings without touching code. */
final class ToolDataController extends Controller
{
    public function index(): void
    {
        $this->authorize('content.manage');
        $rows = [];
        foreach (ToolData::KEYS as $key) {
            $schema = ToolDataForm::schemaFor($key);
            $rows[] = [
                'key' => $key, 'title' => $schema['title'] ?? $key, 'tool' => $schema['tool'] ?? null,
                'overridden' => ToolData::isOverridden($key), 'meta' => ToolData::meta($key),
                'modified' => ToolData::modified($key),
            ];
        }
        $this->view('admin/tools/index.twig', ['rows' => $rows]);
    }

    public function edit(string $key): void
    {
        $this->authorize('content.manage');
        $schema = $this->schema($key);
        $data = Session::get('tool_form_' . $key) ?? ToolData::get($key);
        Session::forget('tool_form_' . $key);
        $this->view('admin/tools/edit.twig', [
            'key' => $key, 'schema' => $schema, 'data' => $data,
            'overridden' => ToolData::isOverridden($key), 'meta' => ToolData::meta($key),
        ]);
    }

    public function update(string $key): void
    {
        $this->authorize('content.manage');
        $schema = $this->schema($key);
        $posted = $this->request->input('d');
        $posted = is_array($posted) ? $posted : [];

        [$data, $errors] = (new ToolDataForm($schema))->apply(ToolData::get($key), $posted);
        $errors += $this->check($key, $data);

        if ($errors) {
            // Keep what was typed so the admin only fixes the bad cells.
            Session::put('tool_form_' . $key, $data);
            Session::withOld([], $errors);
            $this->flash('error', 'Not saved: ' . implode(' · ', array_slice(array_values($errors), 0, 4)));
            $this->redirect('/admin/tools/' . $key);
        }

        ToolData::save($key, $data, (string) (Auth::user()['name'] ?? ''));
        Audit::log('tools.update', $key);
        $this->flash('success', ($schema['title'] ?? $key) . ' saved. The site uses the new values now.');
        $this->redirect('/admin/tools/' . $key);
    }

    /** PAYE: copy the latest ruleset so a new rate change only needs the differences. */
    public function addRuleset(): void
    {
        $this->authorize('content.manage');
        $sets = array_values(ToolData::get('paye-rates'));
        $copy = end($sets);
        $next = (new \DateTimeImmutable('first day of next month'))->format('Y-m-d');
        $copy['id'] = 'ke-' . substr($next, 0, 7) . '-new';
        $copy['label'] = 'New ruleset (edit me)';
        $copy['effective_from'] = max($next, date('Y-m-d', strtotime($copy['effective_from'] . ' +1 month')));
        $copy['verified_on'] = date('Y-m-d');
        $sets[] = $copy;
        ToolData::save('paye-rates', $sets, (string) (Auth::user()['name'] ?? ''));
        Audit::log('tools.paye_ruleset_added', $copy['effective_from']);
        $this->flash('success', 'New ruleset added at the bottom, starting ' . $copy['effective_from'] . '. Set its date and rates, then save.');
        $this->redirect('/admin/tools/paye-rates#ruleset-' . (count($sets) - 1));
    }

    public function reset(string $key): void
    {
        $this->authorize('content.manage');
        $this->schema($key);
        ToolData::reset($key);
        Audit::log('tools.reset', $key);
        $this->flash('success', 'Back to the built-in values.');
        $this->redirect('/admin/tools/' . $key);
    }

    private function schema(string $key): array
    {
        $schema = in_array($key, ToolData::KEYS, true) ? ToolDataForm::schemaFor($key) : null;
        if ($schema === null) {
            Response::abort(404);
        }
        return $schema;
    }

    /**
     * Sense checks beyond field types, so a typo can't break a live calculator.
     *
     * @return array<string,string>
     */
    private function check(string $key, array $data): array
    {
        $errors = [];
        $bandCheck = function (array $rows, string $label) use (&$errors): void {
            $prevMax = null;
            foreach ($rows as $i => $r) {
                if (($r[0] ?? 0) > ($r[1] ?? 0)) {
                    $errors["band.$label.$i"] = "$label row " . ($i + 1) . ': "From" is above "To".';
                }
                if ($prevMax !== null && ($r[0] ?? 0) <= $prevMax) {
                    $errors["overlap.$label.$i"] = "$label row " . ($i + 1) . ' overlaps the row above.';
                }
                $prevMax = $r[1] ?? null;
            }
        };
        $payeBands = function (array $bands, string $label) use (&$errors): void {
            $tops = array_keys(array_filter($bands, static fn ($b) => $b['up_to'] === null));
            if (count($tops) !== 1 || end($tops) !== count($bands) - 1) {
                $errors["paye.$label"] = "$label: leave \"Up to\" blank on exactly one band, the top one.";
            }
        };

        switch ($key) {
            case 'mpesa-rates':
                $bandCheck($data['bands'] ?? [], 'M-Pesa fees');
                $bandCheck($data['atm'] ?? [], 'ATM fees');
                break;
            case 'fuliza-rates':
                $bandCheck($data['daily'] ?? [], 'Daily fee');
                break;
            case 'paye-proposals':
                $payeBands($data['zero-paye']['paye']['bands'] ?? [], 'Proposed bands');
                break;
            case 'paye-rates':
                $ids = $dates = [];
                foreach ($data as $i => $set) {
                    $payeBands($set['paye']['bands'] ?? [], 'Ruleset ' . ($set['label'] ?? $i) . ' bands');
                    $ids[] = $set['id'] ?? '';
                    $dates[] = $set['effective_from'] ?? '';
                }
                if (count(array_unique($ids)) !== count($ids)) {
                    $errors['paye.ids'] = 'Each ruleset needs its own ID.';
                }
                if (count(array_unique($dates)) !== count($dates)) {
                    $errors['paye.dates'] = 'Two rulesets start on the same date.';
                }
                try {
                    new RateSet(array_values($data));
                } catch (\Throwable $e) {
                    $errors['paye.shape'] = $e->getMessage();
                }
                break;
            case 'kra-penalties':
                foreach ($data['types'] ?? [] as $t) {
                    if (($t['filing_per_month'] ?? null) === null && (($t['filing_rate'] ?? null) === null || ($t['filing_min'] ?? null) === null)) {
                        $errors['kra.' . ($t['label'] ?? '')] = ($t['label'] ?? 'A tax') . ': give a rate and minimum, or a flat amount per month.';
                    }
                }
                break;
        }
        return $errors;
    }
}
