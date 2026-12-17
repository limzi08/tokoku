<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class AddressController extends Controller
{
   public function store(Request $request)
{
    $data = $request->validate([
        'recipient_name' => ['required', 'string', 'max:100'],
        'phone'          => ['required', 'string', 'max:20'],
        'address'        => ['required', 'string', 'max:500'],
        'city'           => ['required', 'string', 'max:100'],
        'postal_code'    => ['required', 'string', 'max:10'],
    ]);

    // Alamat pertama otomatis jadi alamat utama
    $data['is_default'] = ! $request->user()->addresses()->exists();

    $request->user()->addresses()->create($data);

    return back();
}
}
