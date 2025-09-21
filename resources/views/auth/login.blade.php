@extends('layout')
@section('content')
    <div class="row justify-content-center">
        <div class="col-md-6">
            <h2>Login</h2>
            <form method="POST" action="/login" class="card card-body">
                @csrf
                <div class="mb-3">
                    <label>Email</label>
                    <input name="email" type="email" class="form-control" required />
                </div>
                <div class="mb-3">
                    <label>Password</label>
                    <input name="password" type="password" class="form-control" required />
                </div>
                <button type="submit" class="btn btn-primary">Login</button>
            </form>
            <p class="mt-3"><a href="/register">Create an account</a></p>
        </div>
    </div>
@endsection
