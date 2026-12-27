<?php

namespace humhub\modules\vitrine\controllers;

use humhub\components\access\ControllerAccess;
use humhub\components\Controller;
use humhub\modules\vitrine\components\MemberService;
use Yii;
use yii\web\Response;

/**
 * Handles public contact messages sent from the showcase without exposing
 * member email addresses in the HTML.
 */
class ContactController extends Controller
{
    public $access = ControllerAccess::class;

    public function actionMember()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        if (!Yii::$app->request->isPost) {
            Yii::$app->response->setStatusCode(405);

            return [
                'success' => false,
                'message' => 'Méthode non autorisée.',
            ];
        }

        // Honeypot: pretend success when a bot fills this hidden field.
        if (trim((string)Yii::$app->request->post('website', '')) !== '') {
            return [
                'success' => true,
                'message' => 'Votre message a bien été envoyé au membre.',
            ];
        }

        $slug = strtolower(trim((string)Yii::$app->request->post('slug', '')));
        $name = trim((string)Yii::$app->request->post('name', ''));
        $email = trim((string)Yii::$app->request->post('email', ''));
        $message = trim((string)Yii::$app->request->post('message', ''));

        $errors = [];

        if ($name === '') {
            $errors['name'] = 'Indiquez votre nom.';
        } elseif (mb_strlen($name) > 120) {
            $errors['name'] = 'Le nom est trop long.';
        }

        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Indiquez une adresse email valide.';
        } elseif (mb_strlen($email) > 255) {
            $errors['email'] = 'L’adresse email est trop longue.';
        }

        if ($message === '') {
            $errors['message'] = 'Écrivez votre message.';
        } elseif (mb_strlen($message) > 4000) {
            $errors['message'] = 'Le message est trop long (4000 caractères maximum).';
        }

        $recipient = null;
        if ($slug === '') {
            $errors['slug'] = 'Destinataire introuvable.';
        } else {
            $recipient = MemberService::publishedContactRecipient($slug);
            if ($recipient === null) {
                $errors['slug'] = 'Ce membre ne peut pas être contacté.';
            }
        }

        if (!empty($errors)) {
            Yii::$app->response->setStatusCode(422);

            return [
                'success' => false,
                'message' => 'Veuillez corriger les champs indiqués.',
                'errors' => $errors,
            ];
        }

        $rateKey = 'vitrine-contact-' . sha1((string)Yii::$app->request->userIP);
        if (Yii::$app->cache->get($rateKey)) {
            Yii::$app->response->setStatusCode(429);

            return [
                'success' => false,
                'message' => 'Veuillez patienter quelques secondes avant d’envoyer un nouveau message.',
            ];
        }
        Yii::$app->cache->set($rateKey, 1, 30);

        $memberName = trim((string)($recipient['name'] ?? ''));
        if ($memberName === '') {
            $memberName = 'Membre de la vitrine';
        }

        $replyName = trim((string)preg_replace('/[\r\n]+/', ' ', $name));
        $headerMemberName = trim((string)preg_replace('/[\r\n]+/', ' ', $memberName));

        $body = "Nouveau message depuis la vitrine\n\n"
            . 'De : ' . $replyName . ' <' . $email . ">\n\n"
            . $message . "\n\n"
            . "---\nMessage envoyé via la page membre de la vitrine.";

        try {
            $mail = Yii::$app->mailer->compose()
                ->setTo([$recipient['email'] => $headerMemberName])
                ->setReplyTo([$email => $replyName])
                ->setSubject('Message depuis la vitrine — ' . $headerMemberName)
                ->setTextBody($body);

            if (!$mail->send()) {
                throw new \RuntimeException('Mail transport returned false.');
            }
        } catch (\Throwable $e) {
            Yii::$app->cache->delete($rateKey);
            Yii::error('Contact membre : échec de l’envoi (' . get_class($e) . ').', 'vitrine');
            Yii::$app->response->setStatusCode(500);

            return [
                'success' => false,
                'message' => 'L’envoi du message a échoué. Veuillez réessayer plus tard.',
            ];
        }

        return [
            'success' => true,
            'message' => 'Votre message a bien été envoyé au membre.',
        ];
    }
}
