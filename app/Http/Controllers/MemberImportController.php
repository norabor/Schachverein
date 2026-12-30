<?php

namespace App\Http\Controllers;

use App\Actions\Members\ImportMembers;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Import the existing member list from a CSV file (REQ-015).
 */
class MemberImportController extends Controller
{
    public function create(): View
    {
        return view('import.create', ['columns' => ImportMembers::templateColumns()]);
    }

    public function store(Request $request, ImportMembers $import): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:5120', 'mimes:csv,txt'],
        ], [
            'file.required' => 'Please choose a CSV file.',
            'file.mimes' => 'The file must be a CSV file.',
        ]);

        try {
            $result = $import($request->file('file')->getRealPath(), $request->user());
        } catch (RuntimeException $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        }

        return redirect()->route('import.create')->with('import_result', $result);
    }

    public function template(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ImportMembers::templateColumns(), ';', '"', '');
            fputcsv($out, ['1001', 'Erika', 'Mustermann', '', 'Hauptstraße 1', '10115', 'Berlin', 'DE', '31.12.1980', 'Köln', 'female', '', '', '+49 30 123456', '', 'erika@example.com', '', '', '', 'GER', '01.01.2010', '', 'DE', 'DE89370400440532013000', '', '', ''], ';', '"', '');
            fclose($out);
        }, 'member-import-template.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
