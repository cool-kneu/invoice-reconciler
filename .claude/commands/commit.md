---
description: Commit current changes as small Conventional Commits (no push)
disable-model-invocation: true
argument-hint: "[optional hint: scope or message]"
allowed-tools: Bash(git status:*), Bash(git diff:*), Bash(git log:*), Bash(git add:*), Bash(git commit:*), Read, Grep, Glob
---

Закоміть поточні зміни. Підказка користувача (може бути порожньою): $ARGUMENTS

1. Оглянь: `git status --porcelain`, `git diff`, `git diff --staged`, `git log --oneline -5`.
2. Якщо ти на default branch (`git symbolic-ref --short refs/remotes/origin/HEAD`) або на `main`,
   зупинись і запитай, комітити тут чи в новій гілці.
3. Ніколи не додавай у stage і не коміть: `.env*` (крім `.env.example` без секретів), ключі, облікові дані, файли із секретами або
   файли, показані як видалені лише тому, що sandbox їх приховує. Якщо такий файл є в diff,
   зупинись і скажи про це.
4. Групуй зміни в невеликі логічні коміти. Якщо групування неочевидне, покажи запропоновані групи
   й запитай перед комітом.
5. Додавай файли в stage за явним шляхом (`git add <path>`), ніколи `git add -A` чи `git add .`.
6. Повідомлення: Conventional Commits англійською (`feat:`, `fix:`, `test:`, `docs:`,
   `refactor:`, `chore:`), наказовий спосіб, тема до 72 символів, тіло лише тоді, коли «чому»
   неочевидне.
7. Не роби push, amend, rebase і не використовуй `--no-verify`. Якщо hook падає, повідом про це й
   зупинись.

Заверши коротким звітом українською: які коміти зроблено (`git log --oneline`), що залишилося
незакоміченим, і що ця команда тести НЕ запускала.
