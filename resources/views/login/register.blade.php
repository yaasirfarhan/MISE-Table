<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register</title>
</head>
<body>
    @if ($errors->any())
    <div style="color: red;">
        @foreach ($errors->all() as $error)
            <p>{{ $error }}</p>
        @endforeach
    </div>
    @endif
    <form action="{{ route('register') }}" method="POST">
        @csrf
        <label for="name">Name:</label>
        <input type="text" name="name" id="name" required>
        <br>
        <label for="email">Email:</label>
        <input type="email" name="email" id="email" required>
        <br>
        <label for="password">Password:</label>
        <input type="password" name="password" id="password" required>
        <br>
        <br>
        <label for="peran">Peran:</label>
        <input type="radio" name="peran" id="peran" value="penjual" required>
        <label for="peran">Penjual</label>
        <input type="radio" name="peran" id="peran" value="pengelola" required>
        <label for="peran">Pengelola</label>
        <br>
        <button type="submit">Register</button>
    </form>
    <form action="{{ route('logout') }}" method="POST">
    @csrf
    <button type="submit">Keluar</button>
</form>
</body>
</html>