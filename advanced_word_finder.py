#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
Расширенный скрипт для поиска слов по заданным условиям
"""

def load_russian_words(filename):
    """Загружает слова из файла"""
    words = []
    try:
        with open(filename, 'r', encoding='utf-8') as file:
            for line in file:
                word = line.strip()
                if word and len(word) == 5:  # Только слова из 5 букв
                    words.append(word.lower())
    except FileNotFoundError:
        print(f"Файл {filename} не найден!")
        return []
    except Exception as e:
        print(f"Ошибка при чтении файла: {e}")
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

def analyze_word_structure(word):
    """Анализирует структуру слова"""
    analysis = {
        'word': word,
        'length': len(word),
        'letters': list(word),
        'positions': {}
    }
    
    # Анализируем каждую позицию
    for i, letter in enumerate(word):
        analysis['positions'][i+1] = {
            'letter': letter,
            'position': i+1
        }
    
    return analysis

def find_matching_words(words):
    """Находит все слова, соответствующие условиям"""
    matching_words = []
    
    for word in words:
        if check_word_conditions(word):
            matching_words.append(word)
    
    return matching_words

def print_word_analysis(word):
    """Выводит детальный анализ слова"""
    print(f"\nАнализ слова '{word}':")
    print(f"Длина: {len(word)} букв")
    print("Позиции букв:")
    for i, letter in enumerate(word):
        position = i + 1
        print(f"  {position}: '{letter}'")
    
    # Проверяем каждое условие
    print("\nПроверка условий:")
    print(f"  3-я буква = 'с': {'✓' if word[2] == 'с' else '✗'}")
    print(f"  'с' не на 1-й позиции: {'✓' if word[0] != 'с' else '✗'}")
    print(f"  'л' не на 4-й позиции: {'✓' if word[3] != 'л' else '✗'}")
    print(f"  'е' не на позициях 2,3,4: {'✓' if word[1] != 'е' and word[2] != 'е' and word[3] != 'е' else '✗'}")
    
    # Проверяем запрещенные буквы
    forbidden_letters = {'у', 'к', 'н', 'г', 'ш', 'в', 'а', 'п', 'р', 'о', 'ч', 'м', 'и', 'т', 'ь'}
    found_forbidden = [letter for letter in word if letter in forbidden_letters]
    if found_forbidden:
        print(f"  Нет запрещенных букв: ✗ (найдены: {', '.join(found_forbidden)})")
    else:
        print(f"  Нет запрещенных букв: ✓")

def main():
    print("🔍 Расширенный поиск слов по условиям")
    print("=" * 60)
    print("Условия поиска:")
    print("• Слово из 5 букв")
    print("• 3-я буква = 'с'")
    print("• Буква 'с' не на 1-й позиции")
    print("• Буква 'л' не на 4-й позиции")
    print("• Буква 'е' не на позициях 2,3,4")
    print("• Нет букв: у,к,н,г,ш,в,а,п,р,о,ч,м,и,т,ь")
    print("=" * 60)
    
    # Загружаем слова
    print("📚 Загружаем словарь...")
    words = load_russian_words('Russian.txt')
    if not words:
        return
    
    print(f"✅ Загружено {len(words)} слов из 5 букв")
    
    # Ищем подходящие слова
    print("\n🔍 Ищем подходящие слова...")
    matching_words = find_matching_words(words)
    
    if matching_words:
        print(f"\n🎯 Найдено {len(matching_words)} подходящих слов:")
        print("-" * 40)
        
        for i, word in enumerate(matching_words, 1):
            print(f"{i:2d}. {word}")
        
        # Детальный анализ каждого слова
        print(f"\n📊 Детальный анализ найденных слов:")
        for word in matching_words:
            print_word_analysis(word)
        
        # Статистика
        print(f"\n📈 Статистика:")
        print(f"   Всего слов из 5 букв: {len(words):,}")
        print(f"   Подходящих слов: {len(matching_words)}")
        print(f"   Процент подходящих: {len(matching_words)/len(words)*100:.3f}%")
        
        # Дополнительная информация
        print(f"\n💡 Интересные факты:")
        print(f"   Размер словаря: {len(words):,} слов")
        print(f"   Уникальных букв в найденных словах: {len(set(''.join(matching_words)))}")
        
    else:
        print("\n❌ Подходящих слов не найдено")
        print("\n💭 Возможные причины:")
        print("   • Условия слишком строгие")
        print("   • В словаре нет слов с такой структурой")
        print("   • Ошибка в логике проверки условий")

if __name__ == "__main__":
    main()








