#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
Скрипт для поиска слов по заданным условиям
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

def find_matching_words(words):
    """Находит все слова, соответствующие условиям"""
    matching_words = []
    
    for word in words:
        if check_word_conditions(word):
            matching_words.append(word)
    
    return matching_words

def main():
    print("Поиск слов по условиям:")
    print("- Слово из 5 букв")
    print("- 3 буква = 'с'")
    print("- Буква 'с' не на 1 позиции")
    print("- Буква 'л' не на 4 позиции")
    print("- Буква 'е' не на позициях 2,3,4")
    print("- Нет букв: у,к,н,г,ш,в,а,п,р,о,ч,м,и,т,ь")
    print("-" * 50)
    
    # Загружаем слова
    words = load_russian_words('Russian.txt')
    if not words:
        return
    
    print(f"Загружено {len(words)} слов из 5 букв")
    
    # Ищем подходящие слова
    matching_words = find_matching_words(words)
    
    if matching_words:
        print(f"\nНайдено {len(matching_words)} подходящих слов:")
        for i, word in enumerate(matching_words, 1):
            print(f"{i:2d}. {word}")
    else:
        print("\nПодходящих слов не найдено")
    
    # Дополнительная информация о найденных словах
    if matching_words:
        print(f"\nСтатистика:")
        print(f"Всего слов из 5 букв: {len(words)}")
        print(f"Подходящих слов: {len(matching_words)}")
        print(f"Процент подходящих: {len(matching_words)/len(words)*100:.2f}%")

if __name__ == "__main__":
    main()








