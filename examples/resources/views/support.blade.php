@extends('layouts.app')

@section('content')
    <h1>Support</h1>
    {{-- The chat bubble appears bottom-right; it opens this user's own conversation. --}}
    <x-ezai-chat :session="$session" />
@endsection
