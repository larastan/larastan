<?php

declare(strict_types=1);

namespace Type;

use Composer\InstalledVersions;
use PHPStan\Testing\TypeInferenceTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestConfig;
use Tests\Type\GathersRelationAsserts;

use function Orchestra\Testbench\laravel_version_compare;

final class GeneralTypeTest extends TypeInferenceTestCase
{
    use GathersRelationAsserts;

    /** @return iterable<mixed> */
    public static function dataFileAsserts(): iterable
    {
        // Laravel v12.22.0 contains strict integer validation but reports its
        // Application::VERSION as 12.21.0. Later releases report it correctly.
        $supportsStrictInteger = laravel_version_compare('12.22.0', '>=')
            || InstalledVersions::getPrettyVersion('laravel/framework') === 'v12.22.0';

        yield from self::gatherAssertTypes(__DIR__ . '/data/abort.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/abstract-manager.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/app-make.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/application-make.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/arr-get-pull.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/arr-map.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/arrayable.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/auth.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/benchmark.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/belongs-to-many-pivot-accessor.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/builder-of-type.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/bug-1346.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/bug-1565.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/bug-1718.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/bug-1760.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/bug-1830.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/bug-1985.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/bug-2057.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/bug-2073.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/bug-2111.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/bug-2188.php');
        yield from self::gatherRelationAsserts(__DIR__ . '/data/bug-2283.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/conditionable.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/container-array-access.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/container-make.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/contracts.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/custom-eloquent-builder.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/custom-eloquent-collection.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/database-transaction.php');
        yield from self::gatherRelationAsserts(__DIR__ . '/data/eager-loading-callbacks.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/collection-of-type.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/soft-deletes-static-builder.php');

        if (laravel_version_compare('12.22.0', '>=')) {
            yield from self::gatherAssertTypes(__DIR__ . '/data/arr-every-some.php');

            if (laravel_version_compare('12.24.0', '<') || laravel_version_compare('13.22.0', '>=')) {
                yield from self::gatherAssertTypes(__DIR__ . '/data/arr-every-some-iterable.php');
            }
        }

        if (laravel_version_compare('12.0.0', '>=')) {
            yield from self::gatherAssertTypes(__DIR__ . '/data/date-extension-l12.php');
        } else {
            yield from self::gatherAssertTypes(__DIR__ . '/data/date-extension-l11.php');
        }

        yield from self::gatherAssertTypes(__DIR__ . '/data/eloquent-getter-types.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/eloquent-builder-pluck-value.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/eloquent-where.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/environment-helper.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/event-dispatcher.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/facade-fakes.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/form-request.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/form-request-dynamic-parameters.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/form-request-lifecycle.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/form-request-rule-sources.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/form-request-ambiguous-rules.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/form-request-accessors.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/form-request-expressions.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/gate-facade.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/has-events.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/helpers.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/higher-order-collection-proxy-methods.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/mailable-recipients.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/model-date-column-casts.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/model-factories.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/model-methods.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/model-serialization.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/model-properties-relations.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/model-properties.php');

        if (laravel_version_compare('13.0.0', '>=')) {
            yield from self::gatherAssertTypes(__DIR__ . '/data/model-properties-l13.php');
            yield from self::gatherAssertTypes(__DIR__ . '/data/model-serialization-l13.php');
        }

        if (laravel_version_compare('13.2.0', '>=')) {
            yield from self::gatherAssertTypes(__DIR__ . '/data/model-properties-l13-2.php');
        }

        if (laravel_version_compare('13.50.0', '>=')) {
            yield from self::gatherAssertTypes(__DIR__ . '/data/relation-with-default-l13-50.php');
        }

        yield from self::gatherRelationAsserts(__DIR__ . '/data/model-relations.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/migrator.php');
        yield from self::gatherRelationAsserts(__DIR__ . '/data/model-scopes.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/model-template-class-string.php');
        yield from self::gatherRelationAsserts(__DIR__ . '/data/model-with-relations.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/optional-helper.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/paginator-extension.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/query-builder.php');
        yield from self::gatherRelationAsserts(__DIR__ . '/data/relationship-query-callbacks.php');
        yield from self::gatherRelationAsserts(__DIR__ . '/data/relation-of-type.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/request-header.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/request-object.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/route.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/tappable.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/throw.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/translate.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/translator.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/validation-rules.php');

        if (laravel_version_compare('12.67.0', '>=') && (laravel_version_compare('13.0.0', '<') || laravel_version_compare('13.26.0', '>='))) {
            yield from self::gatherAssertTypes(__DIR__ . '/data/validation-rules-strict-in.php');
        } else {
            yield from self::gatherAssertTypes(__DIR__ . '/data/validation-rules-loose-in.php');
        }

        yield from self::gatherAssertTypes(__DIR__ . '/data/validator.php');

        if ($supportsStrictInteger) {
            yield from self::gatherAssertTypes(__DIR__ . '/data/validation-rules-l12-22.php');
        } elseif (laravel_version_compare('12.21.0', '>=')) {
            yield from self::gatherAssertTypes(__DIR__ . '/data/validation-rules-l12-21.php');
        } else {
            yield from self::gatherAssertTypes(__DIR__ . '/data/validation-rules-before-l12-21.php');
        }

        if (laravel_version_compare('12.0.0', '>=')) {
            yield from self::gatherAssertTypes(__DIR__ . '/data/validation-rules-l12.php');

            if (laravel_version_compare('12.55.0', '<')) {
                yield from self::gatherAssertTypes(__DIR__ . '/data/validation-rules-l12-before-l12-55.php');
            }
        }

        if (laravel_version_compare('12.8.0', '>=')) {
            yield from self::gatherAssertTypes(__DIR__ . '/data/validation-rules-l12-8.php');
            yield from self::gatherAssertTypes(__DIR__ . '/data/form-request-rule-sources-l12-8.php');
        }

        if (laravel_version_compare('12.44.0', '>=')) {
            yield from self::gatherAssertTypes(__DIR__ . '/data/validation-rules-l12-44.php');
        }

        if (laravel_version_compare('12.55.0', '>=')) {
            yield from self::gatherAssertTypes(__DIR__ . '/data/validation-rules-l12-55.php');
        }

        if (laravel_version_compare('13.24.0', '>=')) {
            yield from self::gatherAssertTypes(__DIR__ . '/data/validation-rules-l13.php');
        }

        if (laravel_version_compare('13.36.0', '>=')) {
            yield from self::gatherAssertTypes(__DIR__ . '/data/validation-rules-l13-36.php');
        }

        yield from self::gatherAssertTypes(__DIR__ . '/data/view-exists.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/view.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/where-relation.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/bug-1997.php');
        yield from self::gatherAssertTypes(__DIR__ . '/data/bug-1819.php');

        if (laravel_version_compare('11.28.0', '>=')) {
            yield from self::gatherAssertTypes(__DIR__ . '/data/model-collections-l11-28.php');
        }

        if (laravel_version_compare('13.4.0', '>=')) {
            yield from self::gatherAssertTypes(__DIR__ . '/data/model-collections-l13-4.php');
        }

        if (laravel_version_compare('11.42.0', '<')) {
            yield from self::gatherAssertTypes(__DIR__ . '/data/model.php');
            yield from self::gatherAssertTypes(__DIR__ . '/data/eloquent-builder.php');
        } else {
            yield from self::gatherRelationAsserts(__DIR__ . '/data/model-l11-42.php');
            yield from self::gatherAssertTypes(__DIR__ . '/data/eloquent-builder-l11-42.php');
        }

        if (laravel_version_compare('13.3.0', '>=')) {
            yield from self::gatherAssertTypes(__DIR__ . '/data/model-increment-each-l13-3.php');
        }

        if (laravel_version_compare('13.20.0', '>=')) {
            yield from self::gatherAssertTypes(__DIR__ . '/data/model-increment-each-l13-20.php');
        }

        if (laravel_version_compare('12.0.0', '>=')) {
            yield from self::gatherAssertTypes(__DIR__ . '/data/model-scope-attribute-l12.php');
        }

        if (laravel_version_compare('12.19.0', '>=')) {
            yield from self::gatherAssertTypes(__DIR__ . '/data/eloquent-builder-l12-19.php');
        }

        if (laravel_version_compare('13.31.0', '>=')) {
            yield from self::gatherAssertTypes(__DIR__ . '/data/eloquent-builder-l13-31.php');
        }

        if (laravel_version_compare('12.15.0', '>=')) {
            yield from self::gatherAssertTypes(__DIR__ . '/data/passthru-l12-15.php');
        } else {
            yield from self::gatherAssertTypes(__DIR__ . '/data/passthru.php');
        }

        if (laravel_version_compare('13.30.1', '>=')) {
            yield from self::gatherAssertTypes(__DIR__ . '/data/passthru-l13-30-1.php');
        }

        if (laravel_version_compare('12.41.0', '>=')) {
            yield from self::gatherAssertTypes(__DIR__ . '/data/facades-l12-41.php');
        } elseif (laravel_version_compare('12.20.0', '>=')) {
            yield from self::gatherAssertTypes(__DIR__ . '/data/facades-l12-20.php');
        } else {
            yield from self::gatherAssertTypes(__DIR__ . '/data/facades.php');
        }

        if (laravel_version_compare('11.42.0', '>=') && laravel_version_compare('12.0.0', '<')) {
            yield from self::gatherAssertTypes(__DIR__ . '/data/facades-l11-42.php');
        }

        //##############################################################################################################

        // Console Commands
        yield from self::gatherAssertTypes(__DIR__ . '/../application/app/Console/Commands/BarCommand.php');
        yield from self::gatherAssertTypes(__DIR__ . '/../application/app/Console/Commands/BazCommand.php');
        yield from self::gatherAssertTypes(__DIR__ . '/../application/app/Console/Commands/FooCommand.php');
        yield from self::gatherAssertTypes(__DIR__ . '/../application/app/Console/Commands/RegisteredInKernelCommand.php');
        yield from self::gatherAssertTypes(__DIR__ . '/../application/app/Console/LoadedCommands/LoadedByKernelCommand.php');
    }

    #[DataProvider('dataFileAsserts')]
    public function testFileAsserts(
        string $assertType,
        string $file,
        mixed ...$args,
    ): void {
        $this->assertFileAsserts($assertType, $file, ...$args);
    }

    /** @return string[] */
    public static function getAdditionalConfigFiles(): array
    {
        return [TestConfig::WITH_MIGRATIONS];
    }
}
