<?php

use App\Models\CompanyDetails;
use App\Models\CustomForm;
use App\Models\Faq;
use App\Models\KnowledgeArticle;
use App\Models\KnowledgeCategory;
use App\Models\Page;
use App\Models\RecaptchaSetting;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Str;

if (getenv('APP_ENV') !== 'testing' || getenv('DB_CONNECTION') !== 'sqlite'
    || ! str_starts_with((string) getenv('DB_DATABASE'), '/tmp/gc-phase2b-browser-captcha-')
    || getenv('MAIL_MAILER') !== 'array') {
    throw new RuntimeException('Isolated synthetic CAPTCHA browser database required.');
}
require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (RecaptchaSetting::exists() || CustomForm::exists()) {
    throw new RuntimeException('A fresh synthetic CAPTCHA fixture is required.');
}
CompanyDetails::create(['company_name' => 'Gold-Cheers · Synthetic verification fixture', 'brand_name' => 'Gold-Cheers', 'email' => 'browser@example.test']);
$settings = new RecaptchaSetting;
$settings->forceFill(['id' => 1, 'type' => 'v2_checkbox', 'enabled' => true, 'public_forms' => false, 'version' => 1,
    'site_key' => 'synthetic-browser-site', 'secret_key' => Str::random(40), 'hostnames' => ['goldcheers.com.my'],
    'protected_scopes' => array_fill_keys(['contact', 'custom_forms', 'knowledge_feedback', 'faq_feedback', 'forgot_password'], true)])->save();
foreach (['first-verification-form', 'second-verification-form'] as $slug) {
    $form = CustomForm::create(['status' => 'published', 'title' => Str::headline($slug), 'slug' => $slug,
        'success_message' => 'Synthetic fixture received.', 'requires_recaptcha' => false, 'accepts_submissions' => true]);
    $form->fields()->create(['field_key' => 'name', 'type' => 'text', 'label' => 'Full name', 'sort_order' => 0,
        'definition' => ['key' => 'name', 'type' => 'text', 'label' => 'Full name', 'required' => true]]);
}
Page::create(['page_name' => 'Synthetic embedded forms', 'slug' => 'verification-fixture', 'is_active' => true,
    'page_content' => '<p>[[form:first-verification-form]]</p><p>[[form:second-verification-form]]</p>']);
$category = KnowledgeCategory::create(['name' => 'Synthetic verification', 'slug' => 'synthetic-verification']);
$public = ['category_id' => $category->id, 'status' => 'published', 'published_at' => now()->subDay()];
KnowledgeArticle::create($public + ['title' => 'Synthetic article', 'slug' => 'verification-article', 'excerpt' => 'Synthetic fixture', 'content' => '<p>Guidance.</p>']);
Faq::create($public + ['question' => 'Synthetic question?', 'slug' => 'verification-faq', 'answer' => '<p>Answer.</p>']);
