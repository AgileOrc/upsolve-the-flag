# Upsolve the Flag 
> Because the flag doesn't capture itself.

Personal archive of CTF challenges left unsolved during competitions, revisited and upsolved until the flag is captured.

## What is this?

During a CTF, there's never enough time. This repo is where I dump the challenges I couldn't finish (ran out of time, got stuck, or was just curious about the intended solution) and come back to them later.

Each challenge gets its files, my notes on where I got stuck, and a write-up once it's solved.

## Structure

```
upsolve-the-flag/
├── <event>/
│   └── <year>/
│       └── <category>/
│           └── <challenge-name>/
│               ├── README.md      # description, notes, write-up
│               ├── files/         # original challenge files
│               └── solve/         # exploit / solve scripts
└── README.md
```

Categories: `web` · `pwn` · `crypto` · `rev` · `forensics` · `misc`

## Challenge README template

```markdown
# Challenge Name

- **Event:** 
- **Category:** 
- **Points:** 
- **Status:** unsolved / in progress / upsolved

## Description
(original challenge text)

## Where I got stuck
(what I tried, what blocked me)

## Solution
(write-up, added after upsolving)

## Flag
`flag{...}`

## Takeaways
(what I learned)
```

## Ground rules

1. Try on my own before reading any write-up.
2. Write down what caused the block, not just the solution.
3. Solved = write-up committed.

## Progress

| Event | Year | Category | Challenge | Status |
|-------|------|----------|-----------|--------|
| _(empty for now)_ | | | | |

**Status: still upsolving.**

## Disclaimer

All challenges belong to their respective authors and organizers. This repo is for personal learning only. Challenge files are kept for practice purposes; if an organizer wants something removed, open an issue.