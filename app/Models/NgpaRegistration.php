<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NgpaRegistration extends Model
{
    protected $table = 'ngpa_registrations';

    protected $primaryKey = 'registration_idp';

    protected $fillable = [
        'event_idf',
        'registration_code',
        'qr_code',
        'full_name',
        'age',
        'gender',
        'hospital_name',
        'address',
        'city',
        'pincode',
        'area_name',
        'state',
        'mci_gmc_number',
        'email',
        'whatsapp_number',
        'amount',
        'payment_screenshot',
    ];
}