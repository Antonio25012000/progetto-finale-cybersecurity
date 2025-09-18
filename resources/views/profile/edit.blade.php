<x-layout>
    <main>
        <section>
            <h1 class="text-center my-3">Welcome in your Profile, {{auth()->user()->name}}</h1>
            <div class="container my-5">
                <div class="row justify-content-center">
                    <div class="col-4 mx-auto justify-content-center align-items-center bg-light p-2 rounded">
                        <form action="{{route('profile.update')}}" method="post">
                            @csrf
                            <div class="mb-3">
                                <label for="name" class="form-label">Name</label>
                                <input type="text" class="form-control" name="name" value="{{auth()->user()->name}}">
                            </div>
                            <div class="mb-3">
                                <label for="email" class="form-label">Email address</label>
                                <input type="email" class="form-control" name="email" aria-describedby="emailHelp" value="{{auth()->user()->email}}">
                                <div id="emailHelp" class="form-text">We'll never share your email with anyone else.</div>
                            </div>
                            <div class="mb-3">
                                <label for="password" class="form-label">New Password</label>
                                <input type="text" class="form-control" name="password">
                            </div>
                            <div class="d-flex justify-content-end align-items-center">
                                <button type="submit" class="btn btn-primary">Update Profile</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </section>
    </main>
</x-layout>