// Тест-кейсы REST API «СНТ». Из этого файла собирается Postman-коллекция
// (build-collection.js) и выполняется автоматический прогон (run-tests.js).
// Переменные в фигурных скобках {{...}} подставляются из ответов предыдущих запросов.
// Пароль администратора не хранится в репозитории: {{admin_password}} задаётся
// переменной окружения SNT_ADMIN_PASSWORD (run-tests.js) или переменной коллекции в Postman.

const USER = {first_name: 'Виктория', last_name: 'Садовая', phone: '89111234567', document_number: '4015123456', password: 'Sad2025'};
const USER2 = {first_name: 'Пётр', last_name: 'Соседов', phone: '+79219876543', document_number: '4016654321', password: 'Sosed2025'};

module.exports = [
  // ---------- Регистрация и аутентификация ----------
  {folder: 'Пользователи', name: 'Регистрация — успешно', method: 'POST', path: '/register', role: 'Гость', json: USER, expect: 204},
  {folder: 'Пользователи', name: 'Регистрация второго садовода', method: 'POST', path: '/register', role: 'Гость', json: USER2, expect: 204},
  {folder: 'Пользователи', name: 'Регистрация — ошибка валидации', method: 'POST', path: '/register', role: 'Гость',
    json: {first_name: 'Ivan1', last_name: '', phone: '123', document_number: '12ab', password: 'abc'}, expect: 422},
  {folder: 'Пользователи', name: 'Регистрация — телефон уже занят', method: 'POST', path: '/register', role: 'Гость', json: USER, expect: 422},
  {folder: 'Пользователи', name: 'Вход садовода — успешно', method: 'POST', path: '/login', role: 'Гость',
    json: {phone: USER.phone, password: USER.password}, expect: 200, save: {user_token: 'data.token'}},
  {folder: 'Пользователи', name: 'Вход второго садовода', method: 'POST', path: '/login', role: 'Гость',
    json: {phone: USER2.phone, password: USER2.password}, expect: 200, save: {user2_token: 'data.token'}},
  {folder: 'Пользователи', name: 'Вход администратора — успешно', method: 'POST', path: '/login', role: 'Гость',
    json: {phone: '89990000000', password: '{{admin_password}}'}, expect: 200, save: {admin_token: 'data.token'}},
  {folder: 'Пользователи', name: 'Вход — неверный пароль', method: 'POST', path: '/login', role: 'Гость',
    json: {phone: USER.phone, password: 'wrong123'}, expect: 401},
  {folder: 'Пользователи', name: 'Вход — пустые поля', method: 'POST', path: '/login', role: 'Гость', json: {}, expect: 422},
  {folder: 'Пользователи', name: 'Профиль — успешно', method: 'GET', path: '/profile', role: 'Садовод', token: 'user_token', expect: 200, save: {user_id: 'data.id'}},
  {folder: 'Пользователи', name: 'Профиль — без токена', method: 'GET', path: '/profile', role: 'Гость', expect: 401},
  {folder: 'Пользователи', name: 'Профиль второго садовода', method: 'GET', path: '/profile', role: 'Садовод 2', token: 'user2_token', expect: 200, save: {user2_id: 'data.id'}},
  {folder: 'Пользователи', name: 'Загрузка фото профиля — успешно', method: 'POST', path: '/profile/photo', role: 'Садовод', token: 'user_token',
    form: {photo: {file: 'files/photo.png'}}, expect: 200},
  {folder: 'Пользователи', name: 'Загрузка фото — недопустимый формат', method: 'POST', path: '/profile/photo', role: 'Садовод', token: 'user_token',
    form: {photo: {file: 'files/document.txt'}}, expect: 422},
  {folder: 'Пользователи', name: 'Загрузка фото — файл не передан', method: 'POST', path: '/profile/photo', role: 'Садовод', token: 'user_token',
    form: {}, expect: 422},
  {folder: 'Пользователи', name: 'Список пользователей — администратор', method: 'GET', path: '/users?search=Сад', role: 'Администратор', token: 'admin_token', expect: 200},
  {folder: 'Пользователи', name: 'Список пользователей — садовод (нет прав)', method: 'GET', path: '/users', role: 'Садовод', token: 'user_token', expect: 403},
  {folder: 'Пользователи', name: 'Назначение роли — неверное значение', method: 'PATCH', path: '/users/{{user2_id}}/role', role: 'Администратор', token: 'admin_token',
    json: {role: 'king'}, expect: 422},

  // ---------- Участки ----------
  {folder: 'Участки', name: 'Добавление участка — успешно', method: 'POST', path: '/plots', role: 'Администратор', token: 'admin_token',
    json: {number: '15', area: 6, cadastral_number: '47:07:0123456:15', user_id: '{{user_id}}'}, expect: 201, save: {plot_id: 'data.id'}},
  {folder: 'Участки', name: 'Добавление участка второго садовода', method: 'POST', path: '/plots', role: 'Администратор', token: 'admin_token',
    json: {number: '16', area: 8.5, user_id: '{{user2_id}}'}, expect: 201, save: {plot2_id: 'data.id'}},
  {folder: 'Участки', name: 'Добавление участка — ошибка валидации', method: 'POST', path: '/plots', role: 'Администратор', token: 'admin_token',
    json: {number: '15', area: -1, cadastral_number: 'abc'}, expect: 422},
  {folder: 'Участки', name: 'Добавление участка — садовод (нет прав)', method: 'POST', path: '/plots', role: 'Садовод', token: 'user_token',
    json: {number: '99', area: 6}, expect: 403},
  {folder: 'Участки', name: 'Мои участки — садовод', method: 'GET', path: '/plots', role: 'Садовод', token: 'user_token', expect: 200},
  {folder: 'Участки', name: 'Просмотр чужого участка', method: 'GET', path: '/plots/{{plot2_id}}', role: 'Садовод', token: 'user_token', expect: 403},
  {folder: 'Участки', name: 'Просмотр несуществующего участка', method: 'GET', path: '/plots/99999', role: 'Администратор', token: 'admin_token', expect: 404},
  {folder: 'Участки', name: 'Изменение участка — успешно', method: 'PATCH', path: '/plots/{{plot_id}}', role: 'Администратор', token: 'admin_token',
    json: {area: 6.2}, expect: 200},
  {folder: 'Участки', name: 'Участки — без токена', method: 'GET', path: '/plots', role: 'Гость', expect: 401},

  // ---------- Категории ----------
  {folder: 'Категории', name: 'Список категорий — гость', method: 'GET', path: '/categories', role: 'Гость', expect: 200},
  {folder: 'Категории', name: 'Создание категории — успешно', method: 'POST', path: '/categories', role: 'Администратор', token: 'admin_token',
    json: {name: 'Субботники'}, expect: 201, save: {category_id: 'data.id'}},
  {folder: 'Категории', name: 'Создание категории — дубликат', method: 'POST', path: '/categories', role: 'Администратор', token: 'admin_token',
    json: {name: 'Субботники'}, expect: 422},
  {folder: 'Категории', name: 'Создание категории — садовод (нет прав)', method: 'POST', path: '/categories', role: 'Садовод', token: 'user_token',
    json: {name: 'Моя категория'}, expect: 403},

  // ---------- Новости и объявления ----------
  {folder: 'Новости', name: 'Создание новости с изображением — успешно', method: 'POST', path: '/posts', role: 'Администратор', token: 'admin_token',
    form: {category_id: '{{category_id}}', title: 'Субботник 20 апреля', text: 'Приглашаем всех садоводов на уборку территории товарищества в 10:00.', image: {file: 'files/photo.png'}},
    expect: 201, save: {post_id: 'data.id'}},
  {folder: 'Новости', name: 'Создание новости — ошибка валидации', method: 'POST', path: '/posts', role: 'Администратор', token: 'admin_token',
    form: {category_id: '9999', title: '', image: {file: 'files/document.txt'}}, expect: 422},
  {folder: 'Новости', name: 'Создание новости — садовод (нет прав)', method: 'POST', path: '/posts', role: 'Садовод', token: 'user_token',
    form: {category_id: '1', title: 'Тест', text: 'Тест'}, expect: 403},
  {folder: 'Новости', name: 'Создание новости — без токена', method: 'POST', path: '/posts', role: 'Гость',
    form: {category_id: '1', title: 'Тест', text: 'Тест'}, expect: 401},
  {folder: 'Новости', name: 'Лента новостей — гость', method: 'GET', path: '/posts?limit=10&offset=0', role: 'Гость', expect: 200},
  {folder: 'Новости', name: 'Новости по категории и поиску', method: 'GET', path: '/posts?category_id={{category_id}}&search=уборк&sort=new', role: 'Гость', expect: 200},
  {folder: 'Новости', name: 'Просмотр новости', method: 'GET', path: '/posts/{{post_id}}', role: 'Гость', expect: 200},
  {folder: 'Новости', name: 'Просмотр несуществующей новости', method: 'GET', path: '/posts/99999', role: 'Гость', expect: 404},
  {folder: 'Новости', name: 'Изменение новости — успешно', method: 'POST', path: '/posts/{{post_id}}', role: 'Администратор', token: 'admin_token',
    form: {title: 'Субботник переносится на 27 апреля'}, expect: 200},
  {folder: 'Категории', name: 'Удаление категории с публикациями', method: 'DELETE', path: '/categories/{{category_id}}', role: 'Администратор', token: 'admin_token', expect: 422},

  // ---------- Взносы ----------
  {folder: 'Взносы', name: 'Начисление взноса — успешно', method: 'POST', path: '/payments', role: 'Администратор', token: 'admin_token',
    json: {plot_id: '{{plot_id}}', type: 'membership', amount: 4500, period: '2025-05'}, expect: 201, save: {payment_id: 'data.id'}},
  {folder: 'Взносы', name: 'Начисление взноса — ошибка валидации', method: 'POST', path: '/payments', role: 'Администратор', token: 'admin_token',
    json: {plot_id: 99999, type: 'gift', amount: 0, period: '2025-13'}, expect: 422},
  {folder: 'Взносы', name: 'Начисление взноса — садовод (нет прав)', method: 'POST', path: '/payments', role: 'Садовод', token: 'user_token',
    json: {plot_id: '{{plot_id}}', type: 'membership', amount: 1, period: '2025-05'}, expect: 403},
  {folder: 'Взносы', name: 'Мои взносы и задолженность', method: 'GET', path: '/payments?status=new', role: 'Садовод', token: 'user_token', expect: 200},
  {folder: 'Взносы', name: 'Оплата чужого взноса', method: 'PATCH', path: '/payments/{{payment_id}}/pay', role: 'Садовод 2', token: 'user2_token', expect: 403},
  {folder: 'Взносы', name: 'Оплата взноса — успешно', method: 'PATCH', path: '/payments/{{payment_id}}/pay', role: 'Садовод', token: 'user_token', expect: 200},
  {folder: 'Взносы', name: 'Повторная оплата взноса', method: 'PATCH', path: '/payments/{{payment_id}}/pay', role: 'Садовод', token: 'user_token', expect: 422},
  {folder: 'Взносы', name: 'Подтверждение оплаты — садовод (нет прав)', method: 'PATCH', path: '/payments/{{payment_id}}/confirm', role: 'Садовод', token: 'user_token', expect: 403},
  {folder: 'Взносы', name: 'Подтверждение оплаты — успешно', method: 'PATCH', path: '/payments/{{payment_id}}/confirm', role: 'Администратор', token: 'admin_token', expect: 200},

  // ---------- Показания счётчиков ----------
  {folder: 'Показания', name: 'Передача показаний — успешно', method: 'POST', path: '/readings', role: 'Садовод', token: 'user_token',
    json: {plot_id: '{{plot_id}}', value: 1520.5, reading_date: '2025-05-25'}, expect: 201},
  {folder: 'Показания', name: 'Передача показаний — меньше предыдущих', method: 'POST', path: '/readings', role: 'Садовод', token: 'user_token',
    json: {plot_id: '{{plot_id}}', value: 1000, reading_date: '31.05.2025'}, expect: 422},
  {folder: 'Показания', name: 'Передача показаний по чужому участку', method: 'POST', path: '/readings', role: 'Садовод', token: 'user_token',
    json: {plot_id: '{{plot2_id}}', value: 10, reading_date: '2025-05-25'}, expect: 403},
  {folder: 'Показания', name: 'История показаний', method: 'GET', path: '/readings', role: 'Садовод', token: 'user_token', expect: 200},

  // ---------- Обращения ----------
  {folder: 'Обращения', name: 'Создание обращения с файлом — успешно', method: 'POST', path: '/appeals', role: 'Садовод', token: 'user_token',
    form: {title: 'Не работает фонарь', text: 'На 3-й линии у участка 15 не горит уличный фонарь.', file: {file: 'files/photo.png'}}, expect: 201, save: {appeal_id: 'data.id'}},
  {folder: 'Обращения', name: 'Создание обращения — ошибка валидации', method: 'POST', path: '/appeals', role: 'Садовод', token: 'user_token',
    form: {title: '', file: {file: 'files/document.txt'}}, expect: 422},
  {folder: 'Обращения', name: 'Создание обращения — без токена', method: 'POST', path: '/appeals', role: 'Гость',
    form: {title: 'Тест', text: 'Тест'}, expect: 401},
  {folder: 'Обращения', name: 'Просмотр чужого обращения', method: 'GET', path: '/appeals/{{appeal_id}}', role: 'Садовод 2', token: 'user2_token', expect: 403},
  {folder: 'Обращения', name: 'Закрытие обращения без ответа', method: 'PATCH', path: '/appeals/{{appeal_id}}', role: 'Администратор', token: 'admin_token',
    json: {status: 'closed'}, expect: 422},
  {folder: 'Обращения', name: 'Ответ на обращение — успешно', method: 'PATCH', path: '/appeals/{{appeal_id}}', role: 'Администратор', token: 'admin_token',
    json: {status: 'in_work', answer: 'Заявка передана электрику, срок — 3 дня.'}, expect: 200},
  {folder: 'Обращения', name: 'Удаление обращения в работе — садовод', method: 'DELETE', path: '/appeals/{{appeal_id}}', role: 'Садовод', token: 'user_token', expect: 403},
  {folder: 'Обращения', name: 'Список обращений — администратор', method: 'GET', path: '/appeals?status=in_work', role: 'Администратор', token: 'admin_token', expect: 200},
  {folder: 'Обращения', name: 'Удаление обращения с файлом — администратор', method: 'DELETE', path: '/appeals/{{appeal_id}}', role: 'Администратор', token: 'admin_token', expect: 204},

  // ---------- Удаление ресурсов ----------
  {folder: 'Новости', name: 'Удаление новости с изображением', method: 'DELETE', path: '/posts/{{post_id}}', role: 'Администратор', token: 'admin_token', expect: 204},
  {folder: 'Новости', name: 'Удаление новости — садовод (нет прав)', method: 'DELETE', path: '/posts/1', role: 'Садовод', token: 'user_token', expect: 403},
  {folder: 'Категории', name: 'Удаление категории — успешно', method: 'DELETE', path: '/categories/{{category_id}}', role: 'Администратор', token: 'admin_token', expect: 204},
  {folder: 'Взносы', name: 'Удаление начисления — успешно', method: 'DELETE', path: '/payments/{{payment_id}}', role: 'Администратор', token: 'admin_token', expect: 204},
  {folder: 'Участки', name: 'Удаление участка — садовод (нет прав)', method: 'DELETE', path: '/plots/{{plot2_id}}', role: 'Садовод', token: 'user_token', expect: 403},
  {folder: 'Участки', name: 'Удаление участка — успешно', method: 'DELETE', path: '/plots/{{plot2_id}}', role: 'Администратор', token: 'admin_token', expect: 204},

  // ---------- Выход ----------
  {folder: 'Пользователи', name: 'Выход из системы', method: 'POST', path: '/logout', role: 'Садовод 2', token: 'user2_token', expect: 204},
  {folder: 'Пользователи', name: 'Запрос с аннулированным токеном', method: 'GET', path: '/profile', role: 'Садовод 2', token: 'user2_token', expect: 401},
  {folder: 'Пользователи', name: 'Несуществующий маршрут', method: 'GET', path: '/unknown', role: 'Гость', expect: 404},
];
