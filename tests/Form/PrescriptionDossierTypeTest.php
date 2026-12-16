<?php

declare(strict_types=1);

namespace App\Tests\Form;

use App\Form\PrescriptionDossierType;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\FormBuilderInterface;

#[AllowMockObjectsWithoutExpectations]
final class PrescriptionDossierTypeTest extends TestCase
{
    /**
     * @return iterable<string, array{bool, list<string>}>
     */
    public static function provideLibelles(): iterable
    {
        yield 'plugin actif' => [true, ['Essais réalisés', 'Prescriptions', 'Conclusions types']];
        yield 'plugin inactif' => [false, ['Rappels réglementaires', "Prescriptions liées à l'exploitation", "Recommandations liées à l'amélioration du niveau de sécurité"]];
    }

    /**
     * @param list<string> $attendus
     */
    #[DataProvider('provideLibelles')]
    public function testLibellesDeLaCategorie(bool $pluginActif, array $attendus): void
    {
        $options = [];
        $builder = $this->createMock(FormBuilderInterface::class);
        $builder->method('add')->willReturnCallback(
            static function (string $name, ?string $type = null, array $opts = []) use (&$options, $builder): FormBuilderInterface {
                if ('type' === $name) {
                    $options = $opts;
                }

                return $builder;
            },
        );

        (new PrescriptionDossierType($pluginActif))->buildForm($builder, []);

        $this->assertSame($attendus, array_keys($options['choices']));
    }
}
