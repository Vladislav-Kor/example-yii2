<?php

namespace app\models\admin\employee;

use app\dto\employee\EmployeeModalDto;
use app\entities\employee\EmployeeId;
use app\entities\organization\OrganizationId;
use app\entities\product\ProductIndividualSettings;
use app\entities\product\ProductIndividualSettingsArray;
use app\repositories\EmployeeRepository;
use app\repositories\EnterpriseRepository;
use app\repositories\Hydrator;
use app\repositories\NotFoundException;
use app\repositories\OrganizationRepository;
use app\repositories\ProductRepository;
use app\services\EmployeeService;
use app\services\EnterpriseService;
use app\services\OrganizationService;
use app\services\ProductService;
use yii\web\Response;
use yii\web\User;

class ChangeEmployee
{
    /**
     * @param array    $post
     * @param Response $response
     * @param User     $user
     */
    public function execute($post, $user, $response): array
    {
        // Создаем DTO (Data Transfer Object) для организации на основе данных из $post
        $dto = new EmployeeModalDto($post);

        try {
            // Создаем сервис для работы с предприятиями (Enterprise)
            $service = new EnterpriseService(new EnterpriseRepository(new Hydrator()));
            // Получаем предприятие, связанное с текущим пользователем (по его ID)
            $enterprise = $service->getEnterpriseByOwnerId($user->id);
            // Создаем сервис для работы с организациями (Organization)
            $service = new OrganizationService(new OrganizationRepository(new Hydrator()));
            // Получаем список всех организаций, принадлежащих данному предприятию
            $organizations = $service->getOrganizationByEnterpriseId($enterprise->getId());
            $organizationId = new OrganizationId($dto->organizationId);
            $organizationIds = array_map(
                fn ($org) => $org->getId()->getValue(),
                $organizations
            );
            // Проверяем, есть ли нужная организация среди доступных
            if (!in_array($organizationId->getValue(), $organizationIds, true)) {
                throw new \InvalidArgumentException('Даннная сущность находится в не доступе для вас');
            }
            $service = new EmployeeService(new EmployeeRepository(new Hydrator()));

            if (in_array('name', $dto->params)) {
                $service->changeName($dto->id, $dto->name);
            }
            if (in_array('picture', $dto->params)) {
                $picture = new PictureSaverEmployee();
                $picture = $picture->save($dto->picture);
                $service->changePicture($dto->id, $picture);
            }
            if (in_array('settings', $dto->params)) {
                // Создаем сервис для работы с продуктами
                $serviceProduct = new ProductService(new ProductRepository(new Hydrator()));
                $item = $service->getEmployee($dto->id);

                // Если у текущего элемента уже есть настройки
                if ($item->getSettings() !== null) {
                    // Проходим по всем настройкам текущего элемента
                    foreach ($item->getSettings()->getArray() as $parameterSetting) {
                        try {
                            // Получаем продукт по ID из параметра текущей настройки
                            $product = $serviceProduct->getProduct($parameterSetting->getValue());

                            // Получаем настройки продукта
                            $settings = $product->getSettings();

                            // Если настройки продукта существуют, удаляем из них текущего сотрудника по его ID
                            if ($settings !== null) {
                                $settings->removeEmployee(new EmployeeId($dto->id));
                            }

                            // Сохраняем обновленные настройки продукта
                            $serviceProduct->changeSettings($product->getId(), $settings);
                        } catch (NotFoundException $th) {
                            // Игнорируем ошибку, если продукт не найден
                        }
                    }
                }

                // Обновляем настройки продукта согласно новым параметрам из DTO
                foreach ($dto->settings->getArray() as $parameterSetting) {
                    try {
                        // Получаем продукт по ID из параметра новой настройки
                        $product = $serviceProduct->getProduct($parameterSetting->getValue());

                        // Получаем текущие настройки продукта
                        $settings = $product->getSettings();

                        if ($settings !== null) {
                            // Если настройки существуют, сначала удаляем сотрудника, затем добавляем с обновленными параметрами
                            // Дабы избежать дубликаты
                            $settings->removeEmployee(new EmployeeId($dto->id));
                            $settings->addEmployee(new ProductIndividualSettings(
                                new EmployeeId($dto->id),
                                $product->getDuration(),
                                $product->getPrice()
                            ));
                        } else {
                            // Если настроек нет, создаем новый объект настроек
                            $new = new ProductIndividualSettingsArray([]);
                            // Добавляем сотрудника с параметрами в новый объект настроек
                            $new->addEmployee(new ProductIndividualSettings(
                                new EmployeeId($dto->id),
                                $product->getDuration(),
                                $product->getPrice()
                            ));
                            // Устанавливаем новые настройки продукту
                            $product->setSettings($new);
                        }

                        // Сохраняем обновленные настройки продукта
                        $serviceProduct->changeSettings($product->getId(), $settings);
                    } catch (NotFoundException $th) {
                        // Игнорируем ошибку, если продукт не найден
                    }
                }

                // Обновляем настройки самого элемента с новыми данными из DTO
                $service->changeSettings($dto->id, $dto->settings);
            }

            return ['ok'];
        } catch (\InvalidArgumentException|NotFoundException  $th) {
            // В случае ошибки устанавливаем HTTP статус 400 (Bad Request)
            $response->setStatusCode(400);

            // Возвращаем информацию об исключении в ответе
            return ['error' => $th->getMessage()];
        }
    }
}
