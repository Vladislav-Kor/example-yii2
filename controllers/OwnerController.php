<?php

namespace app\controllers;

/**
 * Работа с страницей администратора
 */
class OwnerController extends Controller
{
    // Обработка запроса на восстановление пароля через AJAX POST: отправка письма с ссылкой на восстановление, если пользователь найден по email
    public function actionForgot()
    {
        if (\Yii::$app->request->isPost && \Yii::$app->request->isAjax) {
            $post = \Yii::$app->request->post();
            $model = new OwnerLogin();

            try {
                // Пытаемся найти пользователя по email из данных POST
                $user = $model->findByEmail($post);
            } catch (\InvalidArgumentException | NotFoundException $exp) {
                // Возвращаем JSON с ошибкой, если email не найден или некорректен
                $response = \Yii::$app->response;
                $response->statusCode = 200;
                $response->format = Response::FORMAT_JSON;
                $response->data = ['error' => 'Нет такой почты'];

                return $response;
            }

            if ($user !== null) {
                // Подготавливаем параметры для шаблонов письма, включая ссылку на страницу смены пароля
                $param = ['page_' => Html::encode(\Yii::$app->params['url'] . 'change-password/' . $user->getAuthKey()->getValue())];

                // Получаем компонент mailer и формируем письмо
                $mailer = \Yii::$app->mailer;
                $message = $mailer->compose(['html' => '@app/mail/forgot/html', 'text' => '@app/mail/forgot/text'], $param)
                    ->setFrom(\Yii::$app->params['mailer'])         // отправитель из параметров приложения
                    ->setTo($post['email'])                          // адресат - email из POST
                    ->setSubject('Восстановление пароля'); // тема письма
                $message->send();  // отправляем письмо

                // Формируем успешный ответ JSON
                $response = \Yii::$app->response;
                $response->format = Response::FORMAT_JSON;
                $response->data = ['ok' => 'Уведомление успешно отправлено на почту'];
            } else {
                // Если пользователь не найден, возвращаем ошибку
                $response = \Yii::$app->response;
                $response->format = Response::FORMAT_JSON;
                $response->data = ['error' => 'Что-то пошло не так'];
            }

            return $response;
        }

        // Если запрос не POST или не AJAX, возвращаем ошибку
        $response = \Yii::$app->response;
        $response->format = Response::FORMAT_JSON;
        $response->data = 'error';

        return $response;
    }

    // Отображение страницы для смены пароля при наличии токена и POST-запроса
    public function actionForgotPage()
    {
        if (null !== \Yii::$app->request->get('token', null) && \Yii::$app->request->isPost) {
            $token = \Yii::$app->request->get('token');
            $post = \Yii::$app->request->post();
            $model = new LoginForm();
            $arr = array_merge($post, ['authKey' => $token]);

            // Проверяем валидность токена и данных
            if (!$model->findIdentityByAuthKey($arr)) {
                throw new NotFoundHttpException();
            }

            // При успешной проверке перенаправляем на главную
            return $this->goHome();
        }

        // Устанавливаем собственный layout для страницы входа
        $this->layout = 'loginAdmin';

        return $this->render('forgot');
    }

    // Обработка AJAX POST запроса для смены пароля владельца через форму
    public function actionForgotPass()
    {
        if (\Yii::$app->request->isPost && \Yii::$app->request->isAjax) {
            $post = \Yii::$app->request->post();
            $response = \Yii::$app->response;
            $model = new ForgotOwnerPass();

            $response->format = Response::FORMAT_JSON;
            // Выполняем действие смены пароля, передавая POST данные и ответ
            $response->data = $model->execute($post, $response);

            return $response;
        }

        // Если не AJAX POST - выбрасываем ошибку 404
        throw new NotFoundHttpException();
    }

    // Действие главной страницы владельца
    public function actionIndex()
    {
        $Url = new Url();
        // Если гость (неавторизован) и не в режиме теста, переадресация на страницу логина
        if (\Yii::$app->user->isGuest && !\defined('YII_TEST')) {
            $this->redirect($Url::to('/owner/login', 'https'));
        }

        // Иначе перенаправление в настройки организации
        return $this->redirect($Url::to('/settings/organization', 'https'));
    }

    // Страница логина владельца с обработкой POST AJAX запроса на аутентификацию
    public function actionLogin()
    {
        // Проверяем, является ли пользователь админом
        if ($this->isAdmin()) {
            try {
                $model = new GetFirstOrg();
                $ord = $model->execute(\Yii::$app->user);

                if ($ord !== '') {
                    // Перенаправляем админа на расписание первой организации
                    return $this->redirect(Url::to('/' . $ord . '/schedule', 'https'));
                }

                // Если организация не найдена - на страницу настроек
                return $this->redirect(Url::to('/settings/organization', 'https'));
            } catch (NotFoundException $th) {
                // При ошибках - на страницу настроек
                return $this->redirect(Url::to('/settings/organization', 'https'));
            }
        }

        // Обработка AJAX POST запроса на логин
        if (\Yii::$app->request->isPost && \Yii::$app->request->isAjax) {
            $response = \Yii::$app->response;
            $model = new LoginForm();

            // Пытаемся войти с данными из POST
            $res = $model->login(\Yii::$app->request->post(), $response);
            $response->format = Response::FORMAT_JSON;
            $response->data = $res;

            return $response;
        }

        // Устанавливаем layout для страницы входа
        $this->layout = 'loginAdmin';

        return $this->render('login');
    }

    // Логаут пользователя и переадресация на страницу логина
    public function actionLogout()
    {
        \Yii::$app->user->logout();

        $this->redirect(Url::to('/owner/login', 'https'));
    }

    // Страница организации владельца с проверкой авторизации
    public function actionOrganization()
    {
        if (\Yii::$app->user->isGuest && !\defined('YII_TEST')) {
            $this->redirect(Url::to('/owner/login', 'https'));
        }

        $this->layout = 'owner/owner-organization';

        // Формируем меню для страницы организации
        $menu = $this->renderPartial('menu', [
            'param' => ['organization' => null]
        ]);

        return $this->render('organization', ['menu' => $menu]);
    }

    // Обработка AJAX запросов для админской части с разными действиями
    public function actionOther()
    {
        // Проверяем права администратора и AJAX-запрос
        if (!$this->isAdmin() || !\Yii::$app->request->isAjax) {
            throw new NotFoundHttpException();
        }

        $get = \Yii::$app->request->get();
        $post = [];
        if (\Yii::$app->request->isPost) {
            $post = \Yii::$app->request->post();
        }
        $response = \Yii::$app->response;

        if (isset($get['action'])) {
            switch ($get['action']) {
                case 'add-employee':
                    $model = new AddEmployee();
                    $res = $model->execute($post, \Yii::$app->user, $response);
                    break;
                default:
                    $response->setStatusCode(401);
                    $res = ['error' => 'action not found'];
            }
            $response->format = Response::FORMAT_JSON;
            $response->data = $res;

            return $response;
        }

        throw new NotFoundHttpException();
    }

    // Регистрация нового владельца через POST запрос
    public function actionRegistration()
    {
        if (\Yii::$app->request->isPost) {
            $post = \Yii::$app->request->post();
            $model = new LoginForm();

            $response = \Yii::$app->response;
            $response->format = Response::FORMAT_JSON;
            $res = $model->registration($post, $response);
            $response->data = $res;

            return $response;
        }

        throw new NotFoundHttpException();
    }

    // Страница услуг владельца с проверкой авторизации
    public function actionServices()
    {
        if (\Yii::$app->user->isGuest && !\defined('YII_TEST')) {
            return $this->redirect(Url::to('/owner/login', 'https'));
        }

        $this->layout = 'owner/owner-reservation';

        $menu = $this->renderPartial('menu', [
            'param' => $this->getparamsforowner()
        ]);

        return $this->render('services', ['menu' => $menu]);
    }

    // Метод получения параметров для владельца из сервисов и репозиториев
    private function getparamsforowner(): array
    {
        try {
            $service = new EnterpriseService(new EnterpriseRepository(new Hydrator()));
            $enterprise = $service->getEnterpriseByOwnerId(\Yii::$app->user->id);

            $service = new OrganizationService(new OrganizationRepository(new Hydrator()));

            $get = \Yii::$app->request->get();

            $dto = new OrganizationDto([
                'enterpriseId' => $enterprise->getId()->getValue(),
                'id' => $get['organization']
            ]);

            // Получаем организацию по ID
            $organization = $service->getOrganizationById($dto->id);
        } catch (NotFoundException $th) {
            throw new NotFoundHttpException($th->getMessage());
        } catch (\InvalidArgumentException $th) {
            throw new BadRequestHttpException();
        }

        return [
            'organization' => $organization,
            'enterprise' => $enterprise,
            'ownerId' => \Yii::$app->user->id
        ];
    }

    // Проверка, является ли текущий пользователь администратором (авторизован или тестовый режим)
    private function isAdmin(): bool
    {
        return !\Yii::$app->user->isGuest || \defined('YII_TEST');
    }
}
