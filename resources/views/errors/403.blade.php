<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="robots" content="noindex, nofollow" />
  <title>403 — Acesso restrito | Hemoglovida</title>
  <link rel="stylesheet" href="@assetv('css/usuario/erro.css')" />
</head>
<body>
  @php($ehHospital = request()->is('hospital*'))
  <main>
    <h1>403</h1>
    <h2>Acesso restrito</h2>
    @if ($ehHospital)
      <p>Você precisa estar vinculado a um hospital para acessar esta área. Entre com a conta do hospital para continuar.</p>
      <a href="{{ route('gestao.hospital.login') }}">Ir para o login do hospital</a>
    @else
      <p>Você precisa estar vinculado a um hemocentro para acessar esta área. Entre com a conta do hemocentro para continuar.</p>
      <a href="{{ route('gestao.hemocentro.login') }}">Ir para o login do hemocentro</a>
    @endif
  </main>
</body>
</html>
