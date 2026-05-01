<?php

namespace App\Controller\Admin\SuperAdmin;

use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Finder\Finder;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Yaml\Yaml;

#[IsGranted('ROLE_SUPER_ADMIN')]
class TranslationHealthController extends AbstractController
{
    public function __construct(private readonly KernelInterface $kernel)
    {
    }

    #[AdminRoute(path: '/translations/health', name: 'translations_health')]
    public function __invoke(): Response
    {
        $translationsDir = $this->kernel->getProjectDir() . '/translations';
        $finder = new Finder();
        $finder->files()->in($translationsDir)->name('*.de.yaml');

        $rows = [];
        foreach ($finder as $file) {
            $deName = $file->getFilename();
            $enName = str_replace('.de.yaml', '.en.yaml', $deName);
            $dePath = $file->getRealPath();
            $enPath = $translationsDir . '/' . $enName;

            $deData = is_string($dePath) && is_file($dePath) ? (Yaml::parseFile($dePath) ?? []) : [];
            $enData = is_file($enPath) ? (Yaml::parseFile($enPath) ?? []) : [];

            $deKeys = $this->flattenKeys(is_array($deData) ? $deData : []);
            $enKeys = $this->flattenKeys(is_array($enData) ? $enData : []);

            $missingInEn = array_values(array_diff($deKeys, $enKeys));
            $missingInDe = array_values(array_diff($enKeys, $deKeys));

            $rows[] = [
                'domain' => str_replace('.de.yaml', '', $deName),
                'de' => $deName,
                'en' => $enName,
                'missingInEn' => $missingInEn,
                'missingInDe' => $missingInDe,
                'deCount' => count($deKeys),
                'enCount' => count($enKeys),
            ];
        }

        return $this->render('admin/superadmin/translations_health.html.twig', [
            'rows' => $rows,
        ]);
    }

    /** @return string[] */
    private function flattenKeys(array $input, string $prefix = ''): array
    {
        $keys = [];
        foreach ($input as $key => $value) {
            $full = $prefix === '' ? (string) $key : $prefix . '.' . $key;
            if (is_array($value)) {
                $keys = array_merge($keys, $this->flattenKeys($value, $full));
            } else {
                $keys[] = $full;
            }
        }

        sort($keys);
        return $keys;
    }
}

