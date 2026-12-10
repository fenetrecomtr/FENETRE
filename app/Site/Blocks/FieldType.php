<?php

namespace App\Site\Blocks;

/** Blok alanı türü: doğrulama kurallarını ve panel bileşenini (`BlockFieldComponents`) belirler. */
enum FieldType: string
{
    case Text = 'text';
    case Textarea = 'textarea';
    case RichText = 'rich_text';
    case Url = 'url';
    /** E-posta adresi; kişisel veri olduğu için arama metnine ve Markdown ikizine girmez. */
    case Email = 'email';
    /** Heroicons adı (`heroicon-o-bolt`). */
    case Icon = 'icon';
    case Toggle = 'toggle';
    case Select = 'select';
    case Number = 'number';
    /** Medya kütüphanesi kaydı kimliği. */
    case Media = 'media';
    /** Belge koleksiyonundaki (PDF, ZIP, Excel, Word, CSV) medya kütüphanesi kaydı kimliği. */
    case Document = 'document';
    /** Tek bir veritabanı kaydının kimliği. */
    case Reference = 'reference';
    /** Veritabanı kayıtlarının kimlik listesi. */
    case ReferenceList = 'reference_list';
    /** Kısa metinlerin listesi (madde işaretleri, anahtarlar). */
    case StringList = 'string_list';
    case DateTime = 'date_time';
    /** Alt alanlardan oluşan, tekrarlanabilir satırlar. */
    case Repeater = 'repeater';

    /** Düz metin çıkarımında (arama, Markdown) okunan metin türü mü? */
    public function isTextual(): bool
    {
        return in_array($this, [self::Text, self::Textarea, self::RichText, self::StringList, self::Repeater], true);
    }
}
