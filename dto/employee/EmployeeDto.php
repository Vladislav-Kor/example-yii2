<?php

declare(strict_types=1);

namespace app\dto\employee;

use app\entities\employee\EmployeeProductSettings;
use app\entities\employee\EmployeeServices;
use app\entities\product\ProductId;
use MongoDB\BSON\ObjectId;

class EmployeeDto
{
    /**
     * @var string
     */
    public $authKey;

    /**
     * @var string
     */
    public $description;

    /**
     * @var string
     */
    public $enterpriseId;

    /**
     * @var string
     */
    public $id;

    /**
     * @var string
     */
    public $login;

    /**
     * @var string
     */
    public $name;

    /**
     * @var string
     */
    public $password;

    /**
     * @var string
     */
    public $picture;

    /**
     * @var array|EmployeeServices|string
     */
    public $services;

    /**
     * @var array|EmployeeProductSettings|string
     */
    public $settings;

    /**
     * @param array $data
     */
    public function __construct($data = null)
    {
        $this->services = new EmployeeServices();
        $this->settings = new EmployeeProductSettings();
        if (\is_array($data)) {
            if (isset($data['_id'])) {
                if ($data['_id'] instanceof ObjectId) {
                    $this->id = $data['_id']->__toString();
                } else {
                    $this->id = $data['_id'];
                }
            }
            if (isset($data['id'])) {
                $this->id = $data['id'];
            }
            if (isset($data['enterpriseId'])) {
                if ($data['enterpriseId'] instanceof ObjectId) {
                    $this->enterpriseId = $data['enterpriseId']->__toString();
                } else {
                    $this->enterpriseId = $data['enterpriseId'];
                }
            }
            if (isset($data['authKey'])) {
                $this->authKey = $data['authKey'];
            }
            if (isset($data['description'])) {
                if (trim($data['description']) === '') {
                    $this->description = null;
                } else {
                    $this->description = $data['description'];
                }
            }
            if (isset($data['login'])) {
                $this->login = $data['login'];
            }
            if (isset($data['name'])) {
                $this->name = $data['name'];
            }
            if (isset($data['password'])) {
                $this->password = $data['password'];
            }
            if (isset($data['picture'])) {
                if (trim($data['picture']) === '') {
                    $this->picture = null;
                } else {
                    $this->picture = $data['picture'];
                }
            }
            if (isset($data['services'])) {
                if (!is_array($data['services'])) {
                    $data['services'] = json_decode($data['services'], true);
                }

                foreach ($data['services'] as $item) {
                    $this->services->addId(new ProductId($item));
                }
            }
            if (isset($data['settings'])) {
                if (!is_array($data['settings'])) {
                    $data['settings'] = json_decode($data['settings'], true);
                }
                $data['settings'] = $this->removeDuplicates($data['settings']);
                foreach ($data['settings'] as $id) {
                    $this->settings->addId(new ProductId($id));
                }
            }
        }
    }

    private function removeDuplicates($array): array
    {
        $unique = [];
        $result = [];

        foreach ($array as $slot) {
            // Формируем уникальный ключ по времени начала и имени услуги
            $key = $slot;
            if (!isset($unique[$key])) {
                $unique[$key] = true;
                $result[] = $slot;
            }
        }

        return $result;
    }
}
