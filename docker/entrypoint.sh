#!/bin/sh
set -e

echo "📝 Reading APP_KEY and JWT_SECRET from build-time .env..."

APP_KEY_VALUE=$(grep "^APP_KEY=" /var/www/html/.env | cut -d'=' -f2-)
JWT_SECRET_VALUE=$(grep "^JWT_SECRET=" /var/www/html/.env | cut -d'=' -f2-)

echo "   APP_KEY   : $(echo $APP_KEY_VALUE | cut -c1-20)..."
echo "   JWT_SECRET: $(echo $JWT_SECRET_VALUE | cut -c1-20)..."

# Tulis ulang .env dengan APP_DEBUG=false tapi APP_ENV=local
# Trick: gunakan APP_ENV=local agar Laravel tetap baca .env file
# tapi behaviour tetap production (kita set APP_DEBUG=false)
{
  echo "APP_NAME=\"User Auth Service\""
  echo "APP_ENV=local"
  echo "APP_KEY=$APP_KEY_VALUE"
  echo "APP_DEBUG=false"
  echo "APP_URL=http://localhost"
  echo ""
  echo "LOG_CHANNEL=stack"
  echo "LOG_LEVEL=error"
  echo ""
  echo "DB_CONNECTION=mysql"
  echo "DB_HOST=$DB_HOST"
  echo "DB_PORT=${DB_PORT:-3306}"
  echo "DB_DATABASE=$DB_DATABASE"
  echo "DB_USERNAME=$DB_USERNAME"
  echo "DB_PASSWORD=$DB_PASSWORD"
  echo ""
  echo "CACHE_DRIVER=file"
  echo "QUEUE_CONNECTION=sync"
  echo "SESSION_DRIVER=file"
  echo "SESSION_LIFETIME=120"
  echo ""
  echo "JWT_SECRET=$JWT_SECRET_VALUE"
  echo "JWT_ALGO=HS256"
  echo "JWT_TTL=60"
  echo "JWT_REFRESH_TTL=20160"
} > /var/www/html/.env

echo "✅ .env written. Verifying..."
php -r "
require '/var/www/html/vendor/autoload.php';
\$dotenv = Dotenv\Dotenv::createImmutable('/var/www/html');
\$dotenv->load();
echo 'JWT_SECRET from .env: [' . substr(\$_ENV['JWT_SECRET'] ?? 'EMPTY', 0, 20) . ']' . PHP_EOL;
" 2>/dev/null || echo "   (dotenv check skipped)"

echo "⏳ Waiting for MySQL to be ready..."
until php -r "
try {
    new PDO(
        'mysql:host=$DB_HOST;port=${DB_PORT:-3306};dbname=$DB_DATABASE',
        '$DB_USERNAME',
        '$DB_PASSWORD',
        [PDO::ATTR_TIMEOUT => 3]
    );
    echo 'ok';
} catch (Exception \$e) {
    exit(1);
}
" 2>/dev/null | grep -q "ok"; do
  echo "   MySQL not ready yet — retrying in 3s..."
  sleep 3
done

echo "✅ MySQL is ready!"

echo "🔄 Running migrations..."
php artisan migrate --force

echo "🌱 Seeding database..."
php artisan db:seed --force

echo "🚀 Starting services..."
exec /usr/bin/supervisord -c /etc/supervisord.conf
