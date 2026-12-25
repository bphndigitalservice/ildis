<?php

namespace common\tests\unit\components;

use Codeception\Test\Unit;
use common\components\DocumentCounter;
use frontend\controllers\DokumenController;
use Yii;
use yii\base\Module;
use yii\web\NotFoundHttpException;

/**
 * A document is public once a coordinator has published it (is_publish = 1), not before.
 */
class UnpublishedDocumentTest extends Unit
{
    private $transaction;
    private $id;

    protected function _before(): void
    {
        $this->transaction = Yii::$app->db->beginTransaction();
        Yii::$app->db->createCommand()->insert('document', ['tipe_dokumen' => '1', 'judul' => 'Rancangan', 'abstrak' => 'uji-abstrak.pdf', 'is_publish' => 0])->execute();
        $this->id = (int) Yii::$app->db->getLastInsertID();
        Yii::$app->db->createCommand()->insert('data_lampiran', ['id_dokumen' => $this->id, 'judul_lampiran' => 'Naskah', 'dokumen_lampiran' => 'uji-naskah.pdf'])->execute();
    }

    protected function _after(): void
    {
        $this->transaction->rollBack();
    }

    private function publish(): void
    {
        Yii::$app->db->createCommand()->update('document', ['is_publish' => 1], ['id' => $this->id])->execute();
    }

    private function find()
    {
        $method = new \ReflectionMethod(DokumenController::class, 'findModel');

        return $method->invoke(new DokumenController('dokumen', new Module('test')), $this->id);
    }

    public function testDraftIsNotFound(): void
    {
        $this->expectException(NotFoundHttpException::class);
        $this->find();
    }

    public function testPublishedDocumentIsFound(): void
    {
        $this->publish();
        $this->assertSame($this->id, (int) $this->find()->id);
    }

    public function testFilesFollowTheirDocument(): void
    {
        $this->assertFalse(DocumentCounter::isFilePublic('uji-abstrak.pdf'));
        $this->assertFalse(DocumentCounter::isFilePublic('../x/uji-naskah.pdf'));
        $this->publish();
        $this->assertTrue(DocumentCounter::isFilePublic('uji-abstrak.pdf'));
        $this->assertTrue(DocumentCounter::isFilePublic('uji-naskah.pdf'));
        $this->assertTrue(DocumentCounter::isFilePublic('berkas-tanpa-dokumen.pdf'));
    }
}
