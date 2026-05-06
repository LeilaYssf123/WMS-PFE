<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Nouvelle demande admin</title>
</head>
<body>
    <h2>Nouvelle demande de compte admin</h2>

    <p>Un utilisateur a demandé un compte ADMIN et attend votre validation.</p>

    <p><strong>Nom :</strong> {{ $user->name }}</p>
    <p><strong>Email :</strong> {{ $user->email }}</p>
    <p><strong>CIN :</strong> {{ $user->cin }}</p>

    <p>Merci de vérifier ce compte dans le panneau Super Admin.</p>
</body>
</html>