<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex,nofollow">
<title>@yield('title') | KHULO Admin</title>
@vite(['resources/css/app.css'])
</head>
<body class="flex min-h-screen items-center justify-center bg-paper p-4">
<main class="card w-full max-w-md p-6 sm:p-8">
  <x-logo class="mx-auto h-10 w-auto" />
  <h1 class="mt-5 text-center text-2xl">@yield('title')</h1>
  @yield('body')
  <form method="POST" action="{{ route('admin.2fa.logout') }}" class="mt-6 text-center">@csrf<button class="text-sm underline" type="submit">Sign out</button></form>
</main>
</body></html>
