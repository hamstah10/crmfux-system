<?php

namespace App\Controller\Admin\SuperAdmin;

use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;

#[IsGranted('ROLE_SUPER_ADMIN')]
class TranslationFilesController extends AbstractController
{
    public function __construct(private readonly KernelInterface $kernel)
    {
    }

    #[AdminRoute(path: '/translations', name: 'translations')]
    public function index(Request $request): Response
    {
        $translationsDir = $this->kernel->getProjectDir() . '/translations';
        $fs = new Filesystem();
        if (!$fs->exists($translationsDir)) {
            $fs->mkdir($translationsDir);
        }

        $allowedFiles = [
            'messages.de.yaml',
            'messages.en.yaml',
            'crm.de.yaml',
            'crm.en.yaml',
            'invoices.de.yaml',
            'invoices.en.yaml',
            'admin.de.yaml',
            'admin.en.yaml',
        ];
        $defaultContents = [
            'messages.de.yaml' => "app:\n  save: \"Speichern\"\n  cancel: \"Abbrechen\"\n  edit: \"Bearbeiten\"\n  delete: \"Löschen\"\n",
            'messages.en.yaml' => "app:\n  save: \"Save\"\n  cancel: \"Cancel\"\n  edit: \"Edit\"\n  delete: \"Delete\"\n",
            'crm.de.yaml' => "crm:\n  leads: \"Leads\"\n  customers: \"Kunden\"\n  vehicles: \"Fahrzeuge\"\n  quotes: \"Angebote\"\n",
            'crm.en.yaml' => "crm:\n  leads: \"Leads\"\n  customers: \"Customers\"\n  vehicles: \"Vehicles\"\n  quotes: \"Quotes\"\n",
            'invoices.de.yaml' => "invoices:\n  invoice: \"Rechnung\"\n  invoice_number: \"Rechnungsnummer\"\n  due_date: \"Fälligkeitsdatum\"\n  total: \"Gesamt\"\n",
            'invoices.en.yaml' => "invoices:\n  invoice: \"Invoice\"\n  invoice_number: \"Invoice number\"\n  due_date: \"Due date\"\n  total: \"Total\"\n",
            'admin.de.yaml' => "admin:\n  dashboard: \"Dashboard\"\n  settings: \"Einstellungen\"\n  system_languages: \"Sprachen\"\n  text_templates: \"Textvorlagen\"\n",
            'admin.en.yaml' => "admin:\n  dashboard: \"Dashboard\"\n  settings: \"Settings\"\n  system_languages: \"Languages\"\n  text_templates: \"Text templates\"\n",
        ];

        foreach ($allowedFiles as $f) {
            $path = $translationsDir . '/' . $f;
            if (!$fs->exists($path)) {
                file_put_contents($path, $defaultContents[$f] ?? '');
                continue;
            }

            $existing = (string) @file_get_contents($path);
            if (trim($existing) === '' && isset($defaultContents[$f])) {
                file_put_contents($path, $defaultContents[$f]);
            }
        }

        $selected = (string) $request->query->get('file', 'messages.de.yaml');
        if (!in_array($selected, $allowedFiles, true)) {
            $selected = 'messages.de.yaml';
        }

        $selectedPath = $translationsDir . '/' . $selected;
        $content = (string) @file_get_contents($selectedPath);

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('superadmin_translation_file_' . $selected, (string) $request->request->get('_token'))) {
                $this->addFlash('danger', 'Ungültiges CSRF-Token.');

                return $this->redirectToRoute('superadmin__translations', ['file' => $selected]);
            }

            $newContent = (string) $request->request->get('content', '');

            try {
                if (trim($newContent) !== '') {
                    Yaml::parse($newContent);
                }

                file_put_contents($selectedPath, $newContent);
                $this->addFlash('success', sprintf('Datei %s gespeichert.', $selected));
                $content = $newContent;
            } catch (ParseException $e) {
                $this->addFlash('danger', 'YAML-Fehler: ' . $e->getMessage());
                $content = $newContent;
            }
        }

        $fileRows = [];
        foreach ($allowedFiles as $f) {
            $path = $translationsDir . '/' . $f;
            $fileRows[] = [
                'name' => $f,
                'size' => @filesize($path) ?: 0,
                'mtime' => @filemtime($path) ?: null,
            ];
        }

        return $this->render('admin/superadmin/translations_files.html.twig', [
            'files' => $fileRows,
            'selectedFile' => $selected,
            'content' => $content,
        ]);
    }
}
