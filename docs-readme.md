# تعليمات استخدام Laravel Request Docs مع API الدورات التعليمية

تم إعداد المشروع ليعمل مع Laravel Request Docs والـ Course APIs. إليك الخطوات والإعدادات التي تمت:

## التغييرات التي تم إجراؤها

1. تم إضافة doc blocks (LRD annotations) إلى جميع الدوال في `CourseController` لعرضها في Laravel Request Docs:
   - تم إضافة `@LRDpriority` لترتيب الـ APIs
   - تم إضافة `@LRDdescription` لوصف كل API
   - تم تصنيف APIs الدورات ضمن مجموعة "Course APIs"

2. تمت إضافة مسارات الدورات التعليمية إلى:
   - ملف `routes/api.php` للعرض في Laravel Request Docs
   - استمرار عملها من خلال `routes/Tenant/courses-api.php` للتوافق مع نظام الـ tenant

3. تم تعديل ملف `config/request-docs.php`:
   - تم تحديد `'only_route_uri_start_with' => '/api'` لتركيز على مسارات الـ API فقط

4. تم تعديل `bootstrap/app.php`:
   - تم إضافة إشارة لتحميل ملف `routes/Tenant/courses-api.php`

## للوصول إلى API Docs

يمكنك الوصول إلى وثائق الـ API على:
```
https://your-domain.com/request-docs
```

## ملاحظات مهمة

1. **الـ API تعمل في سياقين**:
   - في `api.php` للعرض في Laravel Request Docs
   - في `Tenant/courses-api.php` للاستخدام الفعلي مع نظام الـ tenant

2. **إضافة APIs جديدة**:
   - يجب إضافتها في كلا الملفين للحفاظ على التوافق
   - يجب استخدام LRD annotations للعرض الصحيح في Laravel Request Docs

3. **مكونات Tenant**:
   - التأكد من أن middleware `InitializeTenancyByDomain` و `PreventAccessFromCentralDomains` مضافة للمسارات إذا كنت تستخدمها مع tenant
