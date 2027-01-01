<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2017 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\components\mail;

use humhub\interfaces\MailerInterface;
use Symfony\Component\Mime\Crypto\SMimeSigner;
use Symfony\Component\Mime\Exception\ExceptionInterface as MimeExceptionInterface;
use Yii;
use yii\mail\MessageInterface;

/**
 * Mailer implements a mailer based on SymfonyMailer.
 *
 * @see \yii\symfonymailer\Mailer
 * @since 1.2
 * @author Luke
 */
class Mailer extends \yii\symfonymailer\Mailer implements MailerInterface
{
    /**
     * @inheritdoc
     */
    public $messageClass = 'humhub\components\mail\Message';

    /**
     * @var array of surpressed recipient e-mail addresses
     * @since 1.3
     */
    public $surpressedRecipients = ['david.roberts@example.com', 'sara.schuster@example.com'];

    /**
     * @var string|null Path for the sigining certificate. If provided emails will be digitally signed before sending.
     */
    public $signingCertificatePath = null;

    /**
     * @var string|null Path for the sigining certificate private key. If provided emails will be digitally signed before sending.
     */
    public $signingPrivateKeyPath = null;

    /**
     * @var string|null A passphrase of the private key (if any)
     */
    public $signingPrivateKeyPassphrase = null;

    /**
     * @var string|null Path for extra sigining certificates (i.e. intermidiate certificates).
     */
    public $signingExtraCertsPath = null;

    /**
     * @var int Bitwise operator options for openssl_pkcs7_sign()
     */
    public $signingOptions = PKCS7_DETACHED;

    /**
     * @var SMimeSigner|null
     */
    private $signer = null;

    /**
     * @var static|null copy of this mailer which signs the messages, see [[withSigner()]]
     */
    private ?self $signingMailer = null;

    /**
     * @var bool whether this is the copy which signs the messages
     */
    private bool $isSigningMailer = false;

    /**
     * @inheritdoc
     */
    public function __clone()
    {
        parent::__clone();
        $this->signingMailer = null;
    }

    /**
     * @inheritDoc
     */
    public function compose($view = null, array $params = [])
    {
        $message = parent::compose($view, $params);

        self::ensureHumHubDefaultFromValues($message);

        return $message;
    }

    /**
     * @param MessageInterface $message
     *
     * @return void
     */
    public static function ensureHumHubDefaultFromValues(MessageInterface $message): MessageInterface
    {
        // Set HumHub default from values
        if ($message->getFrom()) {
            return $message;
        }

        $message->setFrom([Yii::$app->settings->get('mailerSystemEmailAddress') => Yii::$app->settings->get('mailerSystemEmailName')]);
        if ($replyTo = Yii::$app->settings->get('mailerSystemEmailReplyTo')) {
            $message->setReplyTo($replyTo);
        }

        return $message;
    }

    /**
     * @inheritdoc
     */
    public function beforeSend($message)
    {
        $headers = $message->getSymfonyEmail()->getHeaders();

        if (!$headers->has('Auto-Submitted')) {
            $headers->addTextHeader('Auto-Submitted', 'auto-generated');
        }
        if (!$headers->has('Precedence')) {
            $headers->addTextHeader('Precedence', 'bulk');
        }
        if (!$headers->has('X-Auto-Response-Suppress')) {
            $headers->addTextHeader('X-Auto-Response-Suppress', 'All');
        }

        return parent::beforeSend($message);
    }

    /**
     * @inheritdoc
     * @param Message $message
     */
    public function sendMessage($message): bool
    {

        // Remove example e-mails
        $address = $message->getTo();

        if (is_array($address)) {
            foreach (array_keys($address) as $email) {
                if ($this->isRecipientSurpressed($email)) {
                    unset($address[$email]);
                }
            }
            if (count($address) == 0) {
                return true;
            }
            $message->setTo($address);
        } elseif ($this->isRecipientSurpressed($address)) {
            return true;
        }

        if ($this->isSigningMailer || $this->signingCertificatePath === null || $this->signingPrivateKeyPath === null) {
            return parent::sendMessage($message);
        }

        try {
            return $this->getSigningMailer()->sendMessage($message);
        } catch (MimeExceptionInterface $ex) {
            // Never send a message without the signature
            Yii::error('Could not sign mail: ' . $ex->getMessage(), 'base');
            return false;
        }
    }

    /**
     * Returns the copy of this mailer which signs the messages
     */
    private function getSigningMailer(): self
    {
        if ($this->signingMailer === null) {
            $this->signer ??= new SMimeSigner(
                $this->signingCertificatePath,
                $this->signingPrivateKeyPath,
                $this->signingPrivateKeyPassphrase,
                $this->signingExtraCertsPath,
                $this->signingOptions,
            );

            // withSigner() doesn't change this mailer
            $this->signingMailer = $this->withSigner($this->signer);
            $this->signingMailer->isSigningMailer = true;
        }

        return $this->signingMailer;
    }

    private function isRecipientSurpressed($email): bool
    {
        $email = strtolower((string) $email);

        foreach ($this->surpressedRecipients as $surpressed) {
            if (str_contains($email, (string) $surpressed)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @inheritDoc
     */
    public function setTransport($transport): void
    {
        $this->signingMailer = null;

        try {
            parent::setTransport($transport);
        } catch (\Exception $ex) {
            Yii::error('Could not set mailer transport: ' . $ex->getMessage(), 'base');
        }
    }
}
