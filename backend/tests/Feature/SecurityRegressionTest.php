<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\V1\MediaController;
use App\Http\Controllers\SeoMetaController;
use App\Models\Plan;
use App\Models\PropertyMedia;
use App\Models\User;
use App\Services\MediaService;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class SecurityRegressionTest extends TestCase
{
    public function test_paid_order_creation_fails_when_payment_gateway_is_unconfigured(): void
    {
        config([
            'services.razorpay.key_id' => null,
            'services.razorpay.key_secret' => null,
        ]);

        try {
            (new PaymentService())->createOrder(new Plan(), new User());
            $this->fail('Expected payment order creation to be rejected.');
        } catch (HttpException $exception) {
            $this->assertSame(503, $exception->getStatusCode());
        }
    }

    public function test_user_cannot_delete_another_users_unattached_media(): void
    {
        $owner = new User();
        $owner->setAttribute('id', 10);
        $attacker = new User();
        $attacker->setAttribute('id', 20);
        $request = Request::create('/api/v1/media/1', 'DELETE');
        $request->setUserResolver(fn () => $attacker);
        $media = new PropertyMedia(['property_id' => null, 'uploaded_by' => $owner->id]);

        try {
            (new MediaController())->destroy($request, $media, new MediaService());
            $this->fail('Expected unauthorized media deletion to be rejected.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }
    }

    public function test_media_ownership_migration_allows_owned_orphan_uploads(): void
    {
        Schema::create('users', fn (Blueprint $table) => $table->id());
        Schema::create('properties', fn (Blueprint $table) => $table->id());
        Schema::create('property_media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
        });

        $migration = require base_path('database/migrations/2026_11_27_130000_add_uploader_to_property_media.php');
        $migration->up();

        DB::table('users')->insert(['id' => 1]);
        DB::table('property_media')->insert(['property_id' => null, 'uploaded_by' => 1]);
        $this->assertDatabaseHas('property_media', ['property_id' => null, 'uploaded_by' => 1]);

        Schema::dropIfExists('property_media');
        Schema::dropIfExists('properties');
        Schema::dropIfExists('users');
    }

    public function test_json_ld_escapes_script_terminators_from_stored_data(): void
    {
        $method = new \ReflectionMethod(SeoMetaController::class, 'meta');
        $response = $method->invoke(
            app(SeoMetaController::class),
            'Property',
            'Description',
            null,
            'https://example.test/property',
            ['name' => '</script><script>alert(1)</script>']
        );

        $this->assertStringNotContainsString('</script><script>alert(1)', $response->getContent());
        $this->assertStringContainsString('\\u003C/script\\u003E', $response->getContent());
    }
}
