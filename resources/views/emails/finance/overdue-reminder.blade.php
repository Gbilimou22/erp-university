<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Rappel — échéance de frais en retard</title>
</head>
<body>
    <p>Bonjour{{ $salutation !== '' ? ' '.$salutation : '' }} {{ $firstName }},</p>

    <p>Une échéance de frais de {{ $remainingAmount }} reste à régler depuis le {{ $dueDate }}.</p>

    <p>
        Vous pouvez consulter votre situation et les options de règlement dans votre espace étudiant :
        <a href="{{ $studentFinanceUrl }}">{{ $studentFinanceUrl }}</a>.
    </p>

    <p>
        Si vous avez déjà réglé cette somme ou si vous souhaitez signaler une contestation,
        veuillez contacter le service Finance.
    </p>

    <p>Cordialement,<br>{{ $establishmentName }}</p>
</body>
</html>
