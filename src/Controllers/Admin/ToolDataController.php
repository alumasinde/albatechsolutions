<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\Response;
use App\Core\Session;
use App\Services\Audit;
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

        switch ($key) {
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
