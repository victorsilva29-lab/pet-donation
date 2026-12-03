<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Serviço temporariamente indisponível | Pet Donation</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { min-height: 100vh; display: grid; place-items: center; background: #fffdfc; color: #444; font-family: Arial, sans-serif; }
        .notice { max-width: 560px; padding: 36px; text-align: center; background: #fff; border: 1px solid #eee; border-radius: 18px; box-shadow: 0 8px 30px rgba(0,0,0,.06); }
        .paw { font-size: 42px; margin-bottom: 12px; }
    </style>
</head>
<body>
    <main class="notice">
        
        <h1 class="h3 mb-3">Não foi possível carregar essas informações</h1>
        <p class="text-muted">O banco de dados está desconectado ou indisponível no momento. O Pet Donation continua acessível, mas esta informação não pôde ser consultada.</p>
        <a href="{{ url('/') }}" class="btn btn-primary mt-2">Voltar ao início</a>
    </main>
</body>
</html>
