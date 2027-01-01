<?php

namespace humhub\tests\codeception\unit\components\mail;

use humhub\components\mail\Mailer;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\RawMessage;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;

class MailerSignatureTest extends HumHubDbTestCase
{
    private string $certificate;
    private string $privateKey;
    private TransportInterface $transport;

    protected function _before()
    {
        parent::_before();

        Yii::$app->settings->set('mailerSystemEmailAddress', 'from@example.com');
        Yii::$app->settings->set('mailerSystemEmailName', 'HumHub Test');

        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        $csr = openssl_csr_new(['commonName' => 'HumHub Test'], $key);
        $certificate = openssl_csr_sign($csr, null, $key, 1);

        $this->certificate = tempnam(sys_get_temp_dir(), 'crt');
        $this->privateKey = tempnam(sys_get_temp_dir(), 'key');
        openssl_x509_export_to_file($certificate, $this->certificate);
        openssl_pkey_export_to_file($key, $this->privateKey);

        $this->transport = new class implements TransportInterface {
            public array $messages = [];

            public function send(RawMessage $message, ?Envelope $envelope = null): ?SentMessage
            {
                $this->messages[] = $message->toString();
                return null;
            }

            public function __toString(): string
            {
                return 'test';
            }
        };
    }

    protected function _after()
    {
        unlink($this->certificate);
        unlink($this->privateKey);

        parent::_after();
    }

    private function send(array $config): bool
    {
        $mailer = new Mailer($config);
        $mailer->setTransport($this->transport);

        $result = true;
        for ($i = 1; $i <= 2; $i++) {
            $result = $mailer->compose()
                ->setFrom('from@example.com')
                ->setTo('to@example.com')
                ->setSubject('Test ' . $i)
                ->setTextBody('Hello')
                ->send() && $result;
        }

        return $result;
    }

    public function testSignedMessage()
    {
        $this->assertTrue($this->send([
            'signingCertificatePath' => $this->certificate,
            'signingPrivateKeyPath' => $this->privateKey,
        ]));

        $this->assertCount(2, $this->transport->messages);
        foreach ($this->transport->messages as $i => $message) {
            $this->assertStringContainsString('multipart/signed', $message);
            $this->assertStringContainsString('Subject: Test ' . ($i + 1), $message);

            $file = tempnam(sys_get_temp_dir(), 'eml');
            file_put_contents($file, $message);
            $this->assertTrue(openssl_pkcs7_verify($file, PKCS7_NOVERIFY));
            unlink($file);
        }
    }

    public function testMessageIsNotSentWithoutSignature()
    {
        file_put_contents($this->privateKey, 'invalid');

        $this->assertFalse($this->send([
            'signingCertificatePath' => $this->certificate,
            'signingPrivateKeyPath' => $this->privateKey,
        ]));
        $this->assertCount(0, $this->transport->messages);
    }

    public function testUnsignedMessage()
    {
        $this->assertTrue($this->send([]));
        $this->assertCount(2, $this->transport->messages);
        $this->assertStringNotContainsString('multipart/signed', $this->transport->messages[0]);
    }
}
