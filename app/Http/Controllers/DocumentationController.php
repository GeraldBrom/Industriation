<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class DocumentationController extends Controller
{
    /**
     * Главная страница документации
     */
    public function index()
    {
        $breadcrumbs = [
            ['label' => 'Главная', 'url' => '/'],
            ['label' => 'Документация', 'url' => null]
        ];

        return view('pages.documentation.index', compact('breadcrumbs'));
    }

    /**
     * Каталоги продукции
     */
    public function products()
    {
        return $this->showDocuments('product', 'Каталоги продукции', 'Подробные каталоги всей продукции компании');
    }

    /**
     * Техническая документация
     */
    public function technical()
    {
        return $this->showDocuments('technical', 'Техническая документация', 'Техническая документация на оборудование');
    }

    /**
     * Брошюры и буклеты
     */
    public function booklets()
    {
        return $this->showDocuments('booklets', 'Брошюры и буклеты', 'Информационные материалы о продукции');
    }

    /**
     * Опросные листы
     */
    public function questionnaire()
    {
        return $this->showDocuments('questionnaire', 'Опросные листы', 'Опросники для подбора оборудования');
    }

    /**
     * Декларации соответствия
     */
    public function declarations()
    {
        return $this->showDocuments('declarations', 'Декларации соответствия', 'Декларации соответствия на продукцию');
    }

    /**
     * Универсальный метод для отображения документов
     */
    private function showDocuments($type, $title, $description)
    {
        $breadcrumbs = [
            ['label' => 'Главная', 'url' => '/'],
            ['label' => 'Документация', 'url' => route('documentation')],
            ['label' => $title, 'url' => null]
        ];

        $documents = $this->getDocumentsByType($type);

        return view('pages.documentation.documents', compact('breadcrumbs', 'documents', 'title', 'description', 'type'));
    }

    /**
     * Получить документы по типу
     */
    private function getDocumentsByType($type)
    {
        return $this->scanDocumentsFolder($type);
    }

    /**
     * Сканировать папку с документами и получить список файлов
     */
    private function scanDocumentsFolder($type)
    {
        $documents = [];
        
        // Пути к папкам
        $imagePath = public_path("assets/images/documents/{$type}");
        $pdfPath = public_path("assets/pdf/documents/{$type}");
        
        // Проверяем существование папки с изображениями
        if (!File::exists($imagePath)) {
            return [];
        }
        
        // Получаем все PNG файлы из папки с изображениями
        $imageFiles = File::glob($imagePath . '/*.png');
        
        foreach ($imageFiles as $imageFile) {
            $filename = pathinfo($imageFile, PATHINFO_FILENAME);
            
            // Ищем соответствующий PDF файл (с учетом разных регистров расширения и пробелов)
            $pdfFile = null;
            $possiblePdfFiles = [
                $pdfPath . '/' . $filename . '.pdf',
                $pdfPath . '/' . $filename . '.PDF',
                $pdfPath . '/' . trim($filename) . '.pdf',
                $pdfPath . '/' . trim($filename) . '.PDF',
                $pdfPath . '/' . $filename . ' .pdf',
                $pdfPath . '/' . $filename . ' .PDF'
            ];
            
            foreach ($possiblePdfFiles as $possiblePdf) {
                if (File::exists($possiblePdf)) {
                    $pdfFile = $possiblePdf;
                    break;
                }
            }
            
            // Если не нашли точное совпадение, ищем по паттерну (убираем лишние пробелы и суффиксы)
            if (!$pdfFile) {
                $cleanFilename = preg_replace('/\s+/', ' ', trim($filename));
                
                // Убираем суффиксы типа "-1", "-001" и т.д.
                $baseFilename = preg_replace('/-\d+$/', '', $cleanFilename);
                
                $pdfFiles = File::glob($pdfPath . '/*.{pdf,PDF}', GLOB_BRACE);
                
                foreach ($pdfFiles as $pdfFilePath) {
                    $pdfBasename = pathinfo($pdfFilePath, PATHINFO_FILENAME);
                    $cleanPdfName = preg_replace('/\s+/', ' ', trim($pdfBasename));
                    
                    // Проверяем точное совпадение
                    if ($cleanFilename === $cleanPdfName) {
                        $pdfFile = $pdfFilePath;
                        break;
                    }
                    
                    // Проверяем совпадение без суффиксов
                    if ($baseFilename === $cleanPdfName) {
                        $pdfFile = $pdfFilePath;
                        break;
                    }
                    
                    // Проверяем совпадение базового имени с базовым именем PDF
                    $basePdfName = preg_replace('/-\d+$/', '', $cleanPdfName);
                    if ($baseFilename === $basePdfName) {
                        $pdfFile = $pdfFilePath;
                        break;
                    }
                }
            }
            
            // Определяем категорию на основе названия файла
            $category = $this->getCategoryFromFilename($filename);
            
            $documents[] = [
                'title' => $filename,
                'image' => 'assets/images/documents/' . $type . '/' . basename($imageFile),
                'pdf' => $pdfFile ? 'assets/pdf/documents/' . $type . '/' . basename($pdfFile) : null,
                'category' => $category,
                'description' => $this->getDescriptionFromFilename($filename, $type)
            ];
        }
        
        return $documents;
    }
    
    /**
     * Определить категорию на основе названия файла
     */
    private function getCategoryFromFilename($filename)
    {
        // Простая логика определения категории по ключевым словам
        $categories = [
            'осушители' => 'Осушители',
            'амортизаторы' => 'Амортизаторы', 
            'приводы' => 'Приводы',
            'блоки подготовки' => 'Подготовка воздуха',
            'распределители' => 'Распределители',
            'захваты' => 'Захваты',
            'генераторы вакуума' => 'Генераторы вакуума',
            'цилиндры' => 'Цилиндры',
            'автоматизация' => 'Автоматизация',
            'промышленность' => 'Промышленность',
            'арматура' => 'Арматура',
            'новинки' => 'Новинки',
            'подготовка' => 'Подготовка воздуха',
            'программные' => 'ПО',
            'энергосберегающий' => 'Энергосбережение',
            'энергоэффективность' => 'Энергоэффективность',
            'опросный лист' => 'Опросные листы',
            'пневмоостров' => 'Пневмоострова',
            'регулятор' => 'Регуляторы',
            'клапан' => 'Клапаны',
            'декларация' => 'Декларации ТС',
            'сертификация' => 'Сертификация',
            'каталог' => 'Каталог'
        ];
        
        $filenameLower = mb_strtolower($filename);
        
        foreach ($categories as $keyword => $category) {
            if (mb_strpos($filenameLower, $keyword) !== false) {
                return $category;
            }
        }
        
        return 'Общие';
    }
    
    /**
     * Получить описание на основе названия файла и типа
     */
    private function getDescriptionFromFilename($filename, $type)
    {
        $typeDescriptions = [
            'technical' => 'Техническая документация на ',
            'booklets' => 'Информационная брошюра: ',
            'questionnaire' => 'Опросный лист: ',
            'declarations' => 'Документ: ',
            'product' => 'Каталог продукции: '
        ];
        
        $prefix = $typeDescriptions[$type] ?? '';
        return $prefix . $filename;
    }


}
