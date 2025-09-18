<x-layout>
    @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif
    <main>
        <section>
            <h1 class="text-center my-3">Welcome in your Profile, {{auth()->user()->name}}</h1>
            <div class="container my-5">
                <div class="row justify-content-center">
                    <div class="col-4 mx-auto justify-content-center align-items-center bg-light p-2 rounded">
                        <p class="text-start">Name: <strong class="text-center">{{auth()->user()->name}}</strong></p>
                        <p class="text-start">Email: <strong class="text-center">{{auth()->user()->email}}</strong></p>
                        <p class="text-start">Password: 
                            <strong class="text-center">{{ str_repeat('•', 8) }}</strong>
                            <small class="text-muted"> (hash lungo {{ $hashLength }} caratteri)</small>
                        </p>
                        <p class="text-start">Role: 
                            <strong>
                            @if(auth()->user()->is_admin)
                                Admin
                            @elseif(auth()->user()->is_writer)
                                Writer
                            @elseif(auth()->user()->is_revisor)
                                Revisor
                            @else
                                User
                            @endif
                            </strong>
                        </p>
                        <div class="d-flex justify-content-end align-items-center">
                            <a class="btn btn-primary" href="{{route('profile.edit')}}">Edit Profile</a>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>
</x-layout>