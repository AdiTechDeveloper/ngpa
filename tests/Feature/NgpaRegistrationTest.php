<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class NgpaRegistrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('ngpa_registrations', function (Blueprint $table) {
            $table->bigIncrements('registration_idp');
            $table->unsignedBigInteger('event_idf');
            $table->string('registration_code')->unique();
            $table->string('qr_code')->nullable();
            $table->string('full_name');
            $table->unsignedInteger('age');
            $table->string('gender');
            $table->string('hospital_name');
            $table->string('city');
            $table->string('pincode');
            $table->string('state');
            $table->string('mci_gmc_number')->unique();
            $table->string('whatsapp_number');
            $table->unsignedInteger('amount');
            $table->string('payment_screenshot');
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        $registration = DB::table('ngpa_registrations')
            ->where('mci_gmc_number', 'TEST-MCI-123')
            ->first();

        if ($registration) {
            File::delete(
                public_path($registration->payment_screenshot),
                public_path($registration->qr_code)
            );
        }

        parent::tearDown();
    }

    public function test_successful_registration_sends_the_ngpa_mart2meta_template(): void
    {
        $this->configureWhatsApp();
        Http::fake([
            'login.mart2meta.com/*' => Http::response([
                'messages' => [
                    ['message_status' => 'accepted'],
                ],
            ]),
        ]);

        $response = $this->post('/register', $this->registrationData());

        $response->assertRedirect(route('ngpa.register'))
            ->assertSessionHas('registration_complete', true)
            ->assertSessionHas('whatsapp_message_sent', true);

        $this->assertDatabaseHas('ngpa_registrations', [
            'full_name' => 'NGPA WHATSAPP USER',
            'whatsapp_number' => '9624695035',
        ]);

        Http::assertSent(function (ClientRequest $request) {
            return $request->url() === 'https://login.mart2meta.com/api/test-uid/contact/send-template'
                && $request['phone_number'] === '919624695035'
                && $request['template_name'] === 'ngpareg_success'
                && $request['template_language'] === 'en_US'
                && $request['template_media_type'] === 'simple'
                && $request['parameters'] === 'NGPA WHATSAPP USER';
        });
    }

    public function test_whatsapp_rejection_does_not_undo_successful_registration(): void
    {
        $this->configureWhatsApp();
        Http::fake([
            'login.mart2meta.com/*' => Http::response([
                'message' => 'Template parameter count does not match.',
            ], 422),
        ]);

        $response = $this->post('/register', $this->registrationData());

        $response->assertRedirect(route('ngpa.register'))
            ->assertSessionHas('registration_complete', true)
            ->assertSessionHas('whatsapp_message_sent', false)
            ->assertSessionHas(
                'whatsapp_message_error',
                'WhatsApp service rejected the message: Template parameter count does not match.'
            );

        $this->assertDatabaseHas('ngpa_registrations', [
            'mci_gmc_number' => 'TEST-MCI-123',
        ]);
    }

    private function configureWhatsApp(): void
    {
        config([
            'services.whatsapp.uid' => 'test-uid',
            'services.whatsapp.token' => 'test-token',
            'services.whatsapp.from_phone_number_id' => 'test-phone-id',
        ]);
    }

    private function registrationData(): array
    {
        return [
            'full_name' => 'Ngpa WhatsApp User',
            'age' => 35,
            'gender' => 'Male',
            'hospital_name' => 'Test Hospital',
            'city' => 'Ahmedabad',
            'pincode' => '380001',
            'state' => 'Gujarat',
            'mci_gmc_number' => 'TEST-MCI-123',
            'whatsapp_number' => '9624695035',
            'payment_screenshot' => UploadedFile::fake()->image('payment.png'),
        ];
    }
}
