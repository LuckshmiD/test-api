composer install
required php >= 8.2
php artisan migrate
php artisan serve
php artisan horizon // {{url}}/horizon/dashboard
php artisan orders:import file.csv //with path

avail queues - default,processing,imports,refunds,notifications
