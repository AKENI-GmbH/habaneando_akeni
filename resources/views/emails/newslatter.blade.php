@extends('emails.email')

@section('content')
    <p>Hallo {{ $customer->first_name }},</p>

    @foreach ($images as $imagePath)
        <img src="{{ $message->embed(Storage::disk('temporary')->path($imagePath)) }}" alt="Image"
            style="max-width: 100%; height: auto;">
    @endforeach

    <p>{{ $content }}</p>
    <p>Viele Grüße<br>Dein Habaneando-Team</p>
@endsection
