<?php

namespace Tests\Architecture;

use FilesystemIterator;
use PhpToken;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * Модуль може імпортувати з іншого модуля лише Events. Shared не залежить від модулів.
 */
class ModuleBoundariesTest extends TestCase
{
    public function test_modules_respect_boundaries(): void
    {
        $app = dirname(__DIR__, 2).'/app';
        $violations = [];
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($app, FilesystemIterator::SKIP_DOTS));

        foreach ($files as $file) {
            $path = substr($file->getPathname(), strlen($app) + 1);

            if ($file->getExtension() !== 'php' || ! preg_match('#^(?:Modules/(\w+)|Shared)/#', $path, $match)) {
                continue;
            }

            foreach ($this->forbiddenReferences(file_get_contents($file->getPathname()), $match[1] ?? null) as $name) {
                $violations[] = "app/{$path}: {$name}";
            }
        }

        $this->assertSame([], $violations, "Порушення меж модулів:\n".implode("\n", $violations));
    }

    #[DataProvider('references')]
    public function test_checker_detects_forbidden_references(string $code, ?string $module, bool $forbidden): void
    {
        $this->assertSame($forbidden, $this->forbiddenReferences("<?php {$code}", $module) !== []);
    }

    public static function references(): array
    {
        return [
            'чужа Action' => ['use App\Modules\Intake\Actions\UploadInvoice;', 'Matching', true],
            'чужа Model' => ['use App\Modules\Intake\Models\Invoice;', 'Matching', true],
            'повне імʼя без use' => ['\App\Modules\Auth\Models\User::query();', 'Intake', true],
            'group use' => ['use App\Modules\Intake\{Models\Invoice};', 'Matching', true],
            'клас рядком' => ['$model = \'App\\\\Modules\\\\Auth\\\\Models\\\\User\';', 'Intake', true],
            'Shared залежить від модуля' => ['use App\Modules\Intake\Events\InvoiceUploaded;', null, true],
            'чужа Event' => ['use App\Modules\Intake\Events\InvoiceUploaded;', 'Extraction', false],
            'власна Model' => ['use App\Modules\Intake\Models\Invoice;', 'Intake', false],
        ];
    }

    /**
     * @param  string|null  $module  модуль файлу; null для Shared
     * @return list<string>
     */
    private function forbiddenReferences(string $code, ?string $module): array
    {
        $forbidden = [];
        $nameTokens = [T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED, T_CONSTANT_ENCAPSED_STRING];

        foreach (PhpToken::tokenize($code) as $token) {
            if (! $token->is($nameTokens)) {
                continue;
            }

            $name = ltrim(str_replace('\\\\', '\\', trim($token->text, '\'"')), '\\');

            if ($name !== 'App\Modules' && ! str_starts_with($name, 'App\Modules\\')) {
                continue;
            }

            $parts = explode('\\', $name);
            $isOwn = $module !== null && ($parts[2] ?? null) === $module;
            $isForeignEvent = $module !== null && ($parts[3] ?? null) === 'Events' && count($parts) > 4;

            if (! $isOwn && ! $isForeignEvent) {
                $forbidden[] = $name;
            }
        }

        return $forbidden;
    }
}
