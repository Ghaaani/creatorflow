<?php

return [
    'eyebrow' => 'Votre espace de création',
    'benefits' => [
        'Votre identité commerciale réunie au même endroit',
        'Interfaces en arabe, français et anglais',
        'Des visuels marketing adaptés à vos produits',
    ],
    'safe_note' => 'Prototype uniquement : aucun compte créé, aucune donnée de connexion collectée, aucun e-mail envoyé.',
    'demo_badge' => 'Prototype',
    'disabled_notice' => 'L’authentification n’est pas encore active. Tous les champs d’identification sont désactivés pour votre sécurité.',
    'or' => 'ou',
    'demo_action' => 'Explorer l’espace de démonstration',
    'demo_explanation' => 'La démonstration s’ouvre sans créer de compte ni se connecter. Les données d’exemple ne sont pas privées.',
    'navigation' => 'Navigation entre les pages du compte',
    'links' => [
        'login' => 'Se connecter',
        'register' => 'Créer un compte',
        'forgot' => 'Mot de passe oublié ?',
        'reset' => 'Aperçu de la réinitialisation',
    ],
    'login' => [
        'title' => 'Ravi de vous revoir',
        'intro' => 'Connectez-vous pour retrouver votre espace CreatorFlow.',
        'card_title' => 'Connexion',
        'card_intro' => 'Vos visuels, produits et informations commerciales seront associés à votre compte dès l’activation de la connexion.',
        'action' => 'Se connecter',
        'disabled_hint' => 'Ne saisissez aucun mot de passe réel dans ce prototype.',
        'fields' => [
            [
                'label' => 'Adresse e-mail',
                'type' => 'email',
                'placeholder' => 'vous@example.org',
            ],
            [
                'label' => 'Mot de passe',
                'type' => 'password',
                'placeholder' => 'Mot de passe',
            ],
        ],
    ],
    'register' => [
        'title' => 'Créer votre compte',
        'intro' => 'Développez une identité reconnaissable pour votre entreprise.',
        'card_title' => 'Commencer',
        'card_intro' => 'Créez votre espace personnel de contenus marketing dès que l’inscription sera disponible.',
        'action' => 'Créer un compte',
        'disabled_hint' => 'L’inscription sera disponible après la mise en place des comptes sécurisés.',
        'fields' => [
            [
                'label' => 'Nom complet',
                'type' => 'text',
                'placeholder' => 'Votre nom complet',
            ],
            [
                'label' => 'E-mail professionnel',
                'type' => 'email',
                'placeholder' => 'vous@example.org',
            ],
            [
                'label' => 'Mot de passe',
                'type' => 'password',
                'placeholder' => 'Choisir un mot de passe',
            ],
            [
                'label' => 'Confirmer le mot de passe',
                'type' => 'password',
                'placeholder' => 'Répéter le mot de passe',
            ],
        ],
    ],
    'forgot' => [
        'title' => 'Mot de passe oublié ?',
        'intro' => 'Une procédure sécurisée sera proposée avec les comptes réels.',
        'card_title' => 'Récupérer l’accès',
        'card_intro' => 'Demandez un lien de réinitialisation dès que l’envoi des e-mails sera activé.',
        'action' => 'Envoyer un lien',
        'disabled_hint' => 'Aucun e-mail de réinitialisation n’est envoyé dans ce prototype.',
        'fields' => [
            [
                'label' => 'E-mail du compte',
                'type' => 'email',
                'placeholder' => 'vous@example.org',
            ],
        ],
    ],
    'reset' => [
        'title' => 'Choisir un nouveau mot de passe',
        'intro' => 'Découvrez le futur parcours sécurisé de réinitialisation.',
        'card_title' => 'Réinitialiser le mot de passe',
        'card_intro' => 'Un jeton de récupération unique et valide sera nécessaire dans la version finale.',
        'action' => 'Réinitialiser',
        'disabled_hint' => 'Cette page n’accepte ni jetons ni mots de passe.',
        'fields' => [
            [
                'label' => 'E-mail du compte',
                'type' => 'email',
                'placeholder' => 'vous@example.org',
            ],
            [
                'label' => 'Nouveau mot de passe',
                'type' => 'password',
                'placeholder' => 'Nouveau mot de passe',
            ],
            [
                'label' => 'Confirmer le mot de passe',
                'type' => 'password',
                'placeholder' => 'Répéter le mot de passe',
            ],
        ],
    ],
];
