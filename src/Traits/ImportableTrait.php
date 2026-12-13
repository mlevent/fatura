<?php

declare(strict_types=1);

namespace Mlevent\Fatura\Traits;

use Mlevent\Fatura\Exceptions\InvalidArgumentException;

trait ImportableTrait
{    
    /**
     * @var boolean
     */
    protected bool $isImported = false;

    /**
     * @var boolean
     */
    protected bool $isImportedDirty = false;

    /**
     * @var boolean
     */
    protected bool $isImportedSafe = false;

    /**
     * modelMap
     *
     * @param array $data
     */
    public static function modelMap(array $data): array
    {
        $reflectionModel     = new \ReflectionClass(get_called_class());
        $importedData        = $reflectionModel->newInstanceWithoutConstructor()->keyMapper($data, true);
        $constructParameters = $reflectionModel->getConstructor()->getParameters();

        $newData = [];
        foreach ($constructParameters as $param) {

            // modelle uyuşan parametreler
            if (isset($importedData[$param->name])) {

                // enum type veriler kontrol ediliyor, veri string olarak geliyorsa enum olarak değiştiriliyor
                $newData[$param->name] = (
                    $param->isDefaultValueAvailable() && $param->getDefaultValue() instanceof \UnitEnum && !$importedData[$param->name] instanceof \UnitEnum
                        ? get_class($param->getDefaultValue())::from($importedData[$param->name])
                        : $importedData[$param->name]
                );
            
            // içe aktarılan veride eksik olan ancak modelde default bulunan parametreler
            } else {
                if (!$param->isDefaultValueAvailable()) {
                    throw new InvalidArgumentException("Parametre eksik gönderildi: {$param->name}", $data, $constructParameters);
                }
                $newData[$param->name] = $param->getDefaultValue();
            }
        }
        return $newData;
    }

    /**
     * importFromApi
     *
     * @param array $data
     */
    public static function importFromApi(array $data)
    {
        return self::newImported($data, true);
    }

    /**
     * import
     *
     * @param array $data
     */
    public static function import(array $data)
    {
        return self::newImported($data, false);
    }

    /**
     * newImported
     * kurucu metot içe aktarma durumuna baktığından, durum kurucudan önce nesneye yazılır.
     *
     * @param array   $data
     * @param boolean $safe
     */
    private static function newImported(array $data, bool $safe): static
    {
        $model = (new \ReflectionClass(static::class))->newInstanceWithoutConstructor();
        $model->isImported     = true;
        $model->isImportedSafe = $safe;
        $model->__construct(...self::modelMap($data));
        return $model;
    }

    /**
     * isImported
     *
     * @return boolean
     */
    public function isImported(): bool
    {
        return $this->isImported;
    }

    /**
     * isImportedDirty
     *
     * @return boolean
     */
    public function isImportedDirty(): bool
    {
        return $this->isImported && $this->isImportedDirty;
    }

    /**
     * isImportedClean
     *
     * @return boolean
     */
    public function isImportedClean(): bool
    {
        return $this->isImported && !$this->isImportedDirty;
    }

    /**
     * isImportedFromModel
     *
     * @return boolean
     */
    public function isImportedFromModel(): bool
    {
        return $this->isImported && !$this->isImportedSafe;
    }

    /**
     * isImportedSafe
     *
     * @return boolean
     */
    public function isImportedSafe(): bool
    {
        return $this->isImportedSafe;
    }
}