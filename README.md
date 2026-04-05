# Subscription Management API

مشروع API لإدارة الاشتراكات مع دعم خطط متعددة، عدة عملات، وفترة تجربة، وحالة دورة الحياة Subscription Lifecycle.

## ما الذي تم تنفيذه

- نظام خطط `Plan` يدعم:
  - أكثر من دورة فوترية `monthly` و `yearly`
  - عملات متعددة `AED`, `USD`, `EGP`
  - فترة تجربة `trial_days`
- هيكلية الاشتراك `Subscription` تدعم الحالات:
  - `trialing`
  - `active`
  - `past_due`
  - `canceled`
- منطق فترة السماح `Grace Period` لمدة 3 أيام بعد فشل الدفع
- جدولة يومية لتشغيل الأمر `app:process-subscriptions`
  - تنتهي تجربة الاشتراك
  - تلغي الاشتراكات التي انتهت فترة السماح فيها
- Seeder جاهز لإنشاء بيانات تجريبية لخطط واشتراك تجريبي

## الهيكلية العامة

- `app/Services/PlanService.php`:
  - إدارة CRUD للخطط وأسعارها داخل معاملة واحدة
- `app/Services/SubscriptionService.php`:
  - إنشاء الاشتراك وتحديث حالته وإلغاؤه
- `app/Services/SubscriptionPaymentService.php`:
  - تسجيل محاولات الدفع وربطها بمنطق الدورة الحياتية
- `app/Models/Plan.php`:
  - تعريف الخطة وعلاقات الأسعار
- `app/Models/PlanPrice.php`:
  - تعريف سعر لكل خطة حسب الدورة والعملة
- `app/Models/Subscription.php`:
  - تتبع حالة الاشتراك وتواريخ الانتهاء والفترة التجريبية
- `app/Models/SubscriptionPaymentAttempt.php`:
  - تخزين محاولات الدفع الناجحة والفاشلة
- `app/Services/SubscriptionLifecycleService.php`:
  - منطق تحويل حالات الاشتراك وتجديد الحالة بعد الدفع
- `app/Http/Controllers/Api/*Controller.php`:
  - طبقة HTTP خفيفة تستدعي الخدمات فقط بدون منطق أعمال مباشر
  - تستخدم `ResponseHandler` trait لتوحيد تنسيق الاستجابات
- `app/Traits/Api/Response/ResponseHandler.php`:
  - Trait لتوحيد تنسيق استجابات API مع success/message/data
- `routes/api.php`:
  - مسارات API تحت `/api/v1`
- `bootstrap/app.php`:
  - سجل أمر المعالجة اليومية

## البيانات المولدة في Seeder

الـ Seeder ينشئ:

- 3 خطط:
  1. Starter
  2. Growth
  3. Enterprise
- كل خطة تحتوي على أسعار:
  - شهري وسنوي
  - AED, USD, EGP
- مستخدم تجريبي:
  - `test@example.com`
  - كلمة المرور: `password`
- اشتراك تجريبي مرتبط بالمستخدم والخطة Starter

## خطوات التشغيل

1. استنساخ المشروع وفتح المجلد
2. ضبط `.env` إلى إعدادات MySQL الخاصة بك:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=subscription_management
DB_USERNAME=root
DB_PASSWORD=
```

3. تثبيت الحزم إن لم تكن مثبتة:

```bash
composer install
```

4. إنشاء قاعدة البيانات في phpMyAdmin أو MySQL:

```sql
CREATE DATABASE subscription_management;
```

5. تنفيذ الميجريشنز:

```bash
php artisan migrate:fresh --force
```

6. تشغيل الـ Seeder:

```bash
php artisan db:seed
```

7. تشغيل الخادم المحلي:

```bash
php artisan serve
```

## نقاط الدخول API

- `GET /api/v1/plans`
- `POST /api/v1/plans`
- `GET /api/v1/plans/{plan}`
- `PUT/PATCH /api/v1/plans/{plan}`
- `DELETE /api/v1/plans/{plan}`

- `GET /api/v1/subscriptions`
- `POST /api/v1/subscriptions`
- `GET /api/v1/subscriptions/{subscription}`
- `PUT/PATCH /api/v1/subscriptions/{subscription}`
- `DELETE /api/v1/subscriptions/{subscription}`

- `POST /api/v1/subscriptions/{subscription}/payments`

## تنسيق استجابات API

جميع استجابات API تتبع التنسيق الموحد:

```json
{
  "success": true,
  "message": "Operation successful",
  "data": { ... }
}
```

- `success`: boolean يشير إلى نجاح العملية
- `message`: رسالة وصفية
- `data`: البيانات المرجعة (قد تكون object أو array أو null)

## تفاصيل حالة الاشتراك

- `trialing`: خلال فترة التجربة
- `active`: مدفوع بنجاح
- `past_due`: فشل الدفع وفترة سماح 3 أيام
- `canceled`: تم إلغاء الاشتراك بعد انتهاء فترة السماح أو الإلغاء اليدوي

## كيف يعمل نظام Grace Period

- عند فشل الدفع، الحالة تتحول إلى `past_due`
- يتم منح المستخدم حق الوصول خلال فترة السماح
- بعد 3 أيام بدون دفعة ناجحة، يتم تحويل الحالة إلى `canceled`

## أمر الجدولة اليومي

تم إضافة الأمر التالي إلى `bootstrap/app.php`:

```php
$schedule->command('app:process-subscriptions')->daily();
```

وهذا الأمر يحقق:

- إنهاء الاشتراكات التجريبية المنتهية
- إلغاء الاشتراكات `past_due` بعد انتهاء فترة السماح

## أوامر الاستخدام و Queue

### تشغيل أمر المعالجة يدويًا

```bash
cd /home/aloha-abdallah/Documents/Subscription\ Management\ API
php artisan app:process-subscriptions
```

### تشغيل عامل الطابور (queue worker)

```bash
cd /home/aloha-abdallah/Documents/Subscription\ Management\ API
php artisan queue:work --queue=default --sleep=3 --tries=3 --timeout=60
```

### تشغيل المجدول يدويًا

```bash
cd /home/aloha-abdallah/Documents/Subscription\ Management\ API
php artisan schedule:run
```

## Cron job

لإضافة Cron job تقوم بتشغيل الـ scheduler كل دقيقة، افتح `crontab -e` وأضف السطر التالي:

```cron
* * * * * cd /home/aloha-abdallah/Documents/Subscription\ Management\ API && php artisan schedule:run >> /dev/null 2>&1
```

## ملاحظات

- التعريفات والبيانات أضيفت يدوياً في المشروع، ويمكن تعديلها بسهولة
- تم اعتماد أسلوب Laravel مباشر: `Form Requests + Services + Eloquent`
- إذا أردت، أستطيع إضافة مجموعة Postman جاهزة بنفس بيانات الاستخدام
