<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    /**
     * @return iterable<string, array{int, string}>
     */
    public static function errorProvider(): iterable
    {
        yield 'forbidden' => [403, "You don't have permission to view this"];
        yield 'server error' => [500, 'Something went wrong here'];
        yield 'maintenance' => [503, 'Back in a moment'];
    }

    #[DataProvider('errorProvider')]
    public function test_errors_have_a_page_of_their_own(int $status, string $headline): void
    {
        Config::set('app.locale', 'en');
        Config::set('app.debug', false);
        Route::get('/__test-error', static fn () => abort($status));

        $this->get('/__test-error')
            ->assertStatus($status)
            ->assertSeeText($headline)
            ->assertSeeText(__("Error {$status}: lead"))
            ->assertSee(route('home'));
    }

    public function test_the_maintenance_page_speaks_the_language_of_the_browser(): void
    {
        Config::set('app.debug', false);
        Route::middleware('web')->get('/__test-error', static fn () => abort(503));

        $this->get('/__test-error', ['Accept-Language' => 'it-IT,it;q=0.9'])
            ->assertStatus(503)
            ->assertSeeText('Torniamo tra un attimo');
    }

    public function test_the_api_answers_errors_in_json(): void
    {
        Config::set('app.debug', false);

        $this->get('/api/v1/does-not-exist')
            ->assertNotFound()
            ->assertJsonStructure(['message']);
    }
}
