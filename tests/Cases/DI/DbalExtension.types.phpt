<?php declare(strict_types = 1);

namespace Tests\Cases\E2E;

use Contributte\Tester\Toolkit;
use Contributte\Tester\Utils\ContainerBuilder;
use Contributte\Tester\Utils\Neonkit;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Types\IntegerType;
use Doctrine\DBAL\Types\StringType;
use Doctrine\DBAL\Types\Type;
use Nette\DI\Compiler;
use Nettrine\DBAL\DI\DbalExtension;
use Tester\Assert;
use Tests\Mocks\DummyService;
use Tests\Mocks\Type\DummyType;
use Tests\Mocks\Type\TestType;

require_once __DIR__ . '/../../bootstrap.php';

// Types
Toolkit::test(function (): void {
	$container = ContainerBuilder::of()
		->withCompiler(static function (Compiler $compiler): void {
			$compiler->addExtension('nettrine.dbal', new DbalExtension());
			$compiler->addConfig(Neonkit::load(<<<'NEON'
				nettrine.dbal:
					types:
						foo: Doctrine\DBAL\Types\StringType
						bar: Doctrine\DBAL\Types\IntegerType
						dummy: @dummyType
					connections:
						default:
							driver: pdo_sqlite
							password: test
							user: test
							path: ":memory:"

				services:
					testType:
						create: \Tests\Mocks\Type\TestType
						tags:
							nettrine.dbal.type: test
					- \Tests\Mocks\DummyService
					dummyType: \Tests\Mocks\Type\DummyType('paramValue')
			NEON
			));
		})->build();

	/** @var Connection $connection */
	$connection = $container->getByType(Connection::class);

	Assert::type(Connection::class, $connection);
	Assert::type(StringType::class, Type::getType('foo'));
	Assert::type(IntegerType::class, Type::getType('bar'));

	$testType = Type::getType('test');
	Assert::type(TestType::class, $testType);
	Assert::type(DummyService::class, $testType->service);

	$dummyType = Type::getType('dummy');
	Assert::type(DummyType::class, $dummyType);
	Assert::same('paramValue', $dummyType->parameter);
});
