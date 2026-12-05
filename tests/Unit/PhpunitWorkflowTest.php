<?php declare( strict_types=1 );

namespace DeepWebSolutions\Config\Tests\Unit;

use DeepWebSolutions\Config\Tests\Support\RunsWorkflowStepsTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;

final class PhpunitWorkflowTest extends TestCase {
	use RunsWorkflowStepsTrait;

	/**
	 * @return array<string, array{array<string, string>, string, array<string, string>}>
	 */
	public static function provide_configs(): array {
		return array(
			'no-config'                        => array( array(), '', array( 'WP_ENV_PHP_VERSION' => '8.5' ) ),
			'unpinned'                         => array( array( '.wp-env.json' => '{ "core": null }' ), '', array( 'WP_ENV_PHP_VERSION' => '8.5' ) ),
			'pinned'                           => array( array( '.wp-env.json' => '{ "phpVersion": "7.4" }' ), '', array() ),
			'pinned-in-the-override'           => array(
				array(
					'.wp-env.json'          => '{}',
					'.wp-env.override.json' => '{ "phpVersion": "7.4" }',
				),
				'',
				array(),
			),
			'pinned-for-one-environment'       => array( array( '.wp-env.json' => '{ "env": { "tests": { "phpVersion": "7.4" } } }' ), '', array() ),
			'pinned-in-the-named-config'       => array(
				array(
					'.wp-env.json'       => '{}',
					'.wp-env.php74.json' => '{ "phpVersion": "7.4" }',
				),
				'.wp-env.php74.json',
				array(),
			),
			'pinned-beside-the-named-override' => array(
				array(
					'.wp-env.php74.json'          => '{}',
					'.wp-env.php74.override.json' => '{ "phpVersion": "7.4" }',
				),
				'.wp-env.php74.json',
				array(),
			),
			'unpinned-in-the-named-config'     => array(
				array(
					'.wp-env.json'       => '{ "phpVersion": "7.4" }',
					'.wp-env.tests.json' => '{}',
				),
				'.wp-env.tests.json',
				array( 'WP_ENV_PHP_VERSION' => '8.5' ),
			),
		);
	}

	/**
	 * @param array<string, string> $files
	 * @param array<string, string> $exported
	 */
	#[DataProvider( 'provide_configs' )]
	public function test_the_site_runs_on_php_version_only_where_the_wp_env_config_pins_no_php( array $files, string $config_file, array $exported ): void {
		$this->write_project( $files );

		$result = $this->run_step(
			'reusable-phpunit.yml',
			'phpunit',
			"Resolve the site's PHP",
			array(
				'PHP_VERSION'        => '8.5',
				'WP_ENV_CONFIG_FILE' => $config_file,
			)
		);

		self::assertSame( 0, $result['status'], $result['output'] );
		self::assertSame( $exported, $result['env'] );
	}

	/**
	 * @return array<string, array{string, array<string, string>}>
	 */
	public static function provide_site_php_versions(): array {
		return array(
			'set'   => array( '8.6', array( 'WP_ENV_PHP_VERSION' => '8.6' ) ),
			'empty' => array( '', array() ),
		);
	}

	/**
	 * @param array<string, string> $exported
	 */
	#[DataProvider( 'provide_site_php_versions' )]
	public function test_wp_env_php_version_is_exported_as_the_site_s_php_unless_empty( string $site_php_version, array $exported ): void {
		$result = $this->run_step( 'reusable-phpunit.yml', 'phpunit', "Override the site's PHP", array( 'SITE_PHP_VERSION' => $site_php_version ) );

		self::assertSame( 0, $result['status'], $result['output'] );
		self::assertSame( $exported, $result['env'] );
	}

	public function test_the_site_s_php_override_runs_after_the_resolved_php_and_before_the_start(): void {
		$steps = self::job( 'reusable-phpunit.yml', 'phpunit' )['steps'] ?? null;
		self::assertIsArray( $steps );

		$order = array( "Resolve the site's PHP", "Override the site's PHP", 'Start wp-env' );
		$names = array();
		foreach ( $steps as $step ) {
			if ( \is_array( $step ) && \in_array( $step['name'] ?? null, $order, true ) ) {
				$names[] = $step['name'];
			}
		}

		self::assertSame( $order, $names );
	}

	public function test_the_end_to_end_workflow_resolves_the_site_s_php_with_this_workflow_s_step(): void {
		$phpunit = self::job( 'reusable-phpunit.yml', 'phpunit' );
		$e2e     = self::job( 'reusable-playwright-e2e.yml', 'e2e' );

		$env = $e2e['env'] ?? array();
		self::assertIsArray( $env );
		self::assertArrayNotHasKey( 'WP_ENV_PHP_VERSION', $env );
		self::assertSame( \array_diff_key( self::step( $phpunit, "Resolve the site's PHP" ), array( 'if' => true ) ), self::step( $e2e, "Resolve the site's PHP" ) );
	}

	public static function provide_copied_steps(): array {
		return array(
			'node-version' => array(
				'Require a Node version in package.json',
				array(
					'reusable-playwright-e2e.yml'      => 'e2e',
					'reusable-release.yml'             => 'build',
					'reusable-scripts-styles-lint.yml' => 'lint',
				),
			),
			'wp-env-check' => array(
				'Install npm dependencies',
				array(
					'reusable-playwright-e2e.yml' => 'e2e',
					'reusable-release.yml'        => 'test',
				),
			),
		);
	}

	/**
	 * @param array<string, string> $copies
	 */
	#[DataProvider( 'provide_copied_steps' )]
	public function test_each_copy_of_a_step_runs_this_workflow_s_script( string $name, array $copies ): void {
		$script = self::step( self::job( 'reusable-phpunit.yml', 'phpunit' ), $name )['run'] ?? null;
		self::assertIsString( $script );

		foreach ( $copies as $workflow => $job ) {
			self::assertSame( $script, self::step( self::job( $workflow, $job ), $name )['run'] ?? null, $workflow );
		}
	}

	/**
	 * @return array<mixed>
	 */
	protected static function job( string $workflow, string $job ): array {
		$definition = Yaml::parseFile( __DIR__ . '/../../.github/workflows/' . $workflow );
		self::assertIsArray( $definition );
		self::assertIsArray( $definition['jobs'] ?? null );
		self::assertIsArray( $definition['jobs'][ $job ] ?? null );

		return $definition['jobs'][ $job ];
	}

	/**
	 * @param array<mixed> $job
	 *
	 * @return array<mixed>
	 */
	protected static function step( array $job, string $name ): array {
		self::assertIsArray( $job['steps'] ?? null );
		foreach ( $job['steps'] as $step ) {
			if ( \is_array( $step ) && ( $step['name'] ?? null ) === $name ) {
				return $step;
			}
		}

		self::fail( "No step named '$name'." );
	}
}
