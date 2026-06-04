#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
Скрипт для поиска слов в большом файле russian (1).txt
"""

def load_words_from_large_file(filename):
    """Загружает слова из большого файла"""
    words = []
    try:
        print(f"📚 Загружаем слова из файла {filename}...")
        with open(filename, 'r', encoding='utf-8') as file:
            for line_num, line in enumerate(file, 1):
                word = line.strip()
                if word and len(word) == 5:  # Только слова из 5 букв
                    words.append(word.lower())
                
                # Показываем прогресс каждые 10000 строк
                if line_num % 10000 == 0:
                    print(f"   Обработано {line_num:,} строк, найдено {len(words)} слов из 5 букв")
                    
    except FileNotFoundError:
        print(f"❌ Файл {filename} не найден!")
        return []
    except Exception as e:
        print(f"❌ Ошибка при чтении файла: {e}")
        return []
    
    return words

def check_word_conditions(word):
    """
    Проверяет слово на соответствие условиям:
    - 3 буква = 'с'
    - буква 'с' не на 1 позиции
    - буква 'л' не на 4 позиции  
    - буква 'е' не на позициях 2,3,4
    - нет букв: у,к,н,г,ш,в,а,п,р,о,ч,м,и,т,ь
    """
    if len(word) != 5:
        return False
    
    # Проверяем 3 букву (индекс 2)
    if word[2] != 'с':
        return False
    
    # Проверяем, что 'с' не на 1 позиции (индекс 0)
    if word[0] == 'с':
        return False
    
    # Проверяем, что 'л' не на 4 позиции (индекс 3)
    if word[3] == 'л':
        return False
    
    # Проверяем, что 'е' не на позициях 2,3,4 (индексы 1,2,3)
    if word[1] == 'е' or word[2] == 'е' or word[3] == 'е':
        return False
    
    # Проверяем отсутствие запрещенных букв
    forbidden_letters = {'у', 'к', 'н', 'г', 'ш', 'в', 'а', 'п', 'р', 'о', 'ч', 'м', 'и', 'т', 'ь'}
    for letter in word:
        if letter in forbidden_letters:
            return False
    
    return True

def find_matching_words(words):
    """Находит все слова, соответствующие условиям"""
    matching_words = []
    
    print("🔍 Ищем подходящие слова...")
    for i, word in enumerate(words):
        if check_word_conditions(word):
            matching_words.append(word)
        
        # Показываем прогресс каждые 5000 слов
        if (i + 1) % 5000 == 0:
            print(f"   Проверено {i+1:,} слов, найдено {len(matching_words)} подходящих")
    
    return matching_words

def analyze_results(words, matching_words):
    """Анализирует результаты поиска"""
    print(f"\n📊 Анализ результатов:")
    print(f"   Всего слов из 5 букв: {len(words):,}")
    print(f"   Подходящих слов: {len(matching_words)}")
    print(f"   Процент подходящих: {len(matching_words)/len(words)*100:.3f}%")
    
    if matching_words:
        # Анализируем уникальные буквы в найденных словах
        all_letters = ''.join(matching_words)
        unique_letters = set(all_letters)
        print(f"   Уникальных букв в найденных словах: {len(unique_letters)}")
        print(f"   Буквы: {', '.join(sorted(unique_letters))}")
        
        # Анализируем позиции букв
        print(f"\n📝 Анализ позиций букв:")
        for i in range(5):
            position_letters = [word[i] for word in matching_words]
            unique_pos_letters = set(position_letters)
            print(f"   Позиция {i+1}: {', '.join(sorted(unique_pos_letters))}")

def main():
    print("🔍 Поиск слов в большом файле по условиям")
    print("=" * 70)
    print("Условия поиска:")
    print("• Слово из 5 букв")
    print("• 3-я буква = 'с'")
    print("• Буква 'с' не на 1-й позиции")
    print("• Буква 'л' не на 4-й позиции")
    print("• Буква 'е' не на позициях 2,3,4")
    print("• Нет букв: у,к,н,г,ш,в,а,п,р,о,ч,м,и,т,ь")
    print("=" * 70)
    
    # Загружаем слова из большого файла
    words = load_words_from_large_file('russian (1).txt')
    if not words:
        return
    
    print(f"✅ Загружено {len(words):,} слов из 5 букв")
    
    # Ищем подходящие слова
    matching_words = find_matching_words(words)
    
    if matching_words:
        print(f"\n🎯 Найдено {len(matching_words)} подходящих слов:")
        print("-" * 50)
        
        for i, word in enumerate(matching_words, 1):
            print(f"{i:2d}. {word}")
        
        # Детальный анализ
        analyze_results(words, matching_words)
        
        # Сохраняем результаты в файл
        output_filename = "found_words_large_file.txt"
        try:
            with open(output_filename, 'w', encoding='utf-8') as f:
                f.write("Слова, найденные в файле russian (1).txt\n")
                f.write("=" * 50 + "\n")
                f.write(f"Всего слов из 5 букв: {len(words):,}\n")
                f.write(f"Подходящих слов: {len(matching_words)}\n")
                f.write(f"Процент подходящих: {len(matching_words)/len(words)*100:.3f}%\n\n")
                
                for i, word in enumerate(matching_words, 1):
                    f.write(f"{i:2d}. {word}\n")
            
            print(f"\n💾 Результаты сохранены в файл: {output_filename}")
            
        except Exception as e:
            print(f"❌ Ошибка при сохранении результатов: {e}")
        
    else:
        print("\n❌ Подходящих слов не найдено")
        print("\n💭 Возможные причины:")
        print("   • Условия слишком строгие")
        print("   • В файле нет слов с такой структурой")
        print("   • Ошибка в логике проверки условий")

if __name__ == "__main__":
    main()








