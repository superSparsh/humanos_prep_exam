# HumanOS Exam Prep Lab — Mobile App Requirements

**For:** Android mobile team  
**From:** Backend / product  
**Note:** Backend is Laravel (Admin + APIs). This doc is **only what the mobile app must do**. Android UI designs will come later.

---

## 1. What the app is

A phone app for MBBS students to practise anatomy MCQs with a **3D model** 
with offline syncing.

Students log in with the **same college student ID** used on the web,  we will verify them the same way for others.
Progress for this product is stored on **our backend**. 

---

## 2. Login

- Student logs in with college-issued credentials (same as web).
- App gets an API token and uses it for all calls.
- Support offline after first login only where content is already downloaded (see packs below).

---

## 3. Home

- Show available quiz / practice entry points from the API (e.g. topics, regions, or assigned quizzes — as backend exposes them).
- Show simple progress where API provides it (e.g. done count, % correct).

---

## 4. Before starting content (3D files)

Anatomy `.glb` files are **large**. Do **not** bundle the whole body in the app.

**On-demand sync:**
1. Student opens a topic / quiz / region.
2. App calls backend for a **pack manifest** (`files`, `total_size`, per-file `version`, plus `pack_version` and optional `cdn_base_url`).
3. Show size → student confirms download.
4. Download files from the returned URLs (usually CDN); keep them on device (cache).
5. Next time: if `pack_version` / file `version` unchanged, use cache; if newer, download only changed files.

**Per question:** load only the few models listed for that question (usually 1–15), not the whole pack into memory at once if avoidable.

---

## 5. Question screen

- **Top:** 3D model with one structure highlighted (recolour target).
- Drag to rotate, pinch to zoom, reset view.
- **No labels / tooltips** on the model (would give away the answer).
- Question text + **4 options** in a 2×2 grid.
- After answer: correct/incorrect, explanation, correct answer, key point, then Next.
- Camera start view and visible parts come from question data (API/JSON fields).

---

## 6. Score / review

- After every **N** questions (backend setting; typically 10): score screen.
- Actions: More questions / Review mistakes / Back to list.
- Review mistakes = retry wrong answers from this session (or as API defines).

---

## 7. Saving answers

- Save every answer (locally first if offline, then sync).
- Send to backend when online. Suggested fields:
  - student id  
  - question id  
  - question version  
  - option chosen  
  - correct yes/no  
  - time taken  
  - platform (`mobile`)  
  - timestamp  

---

## 8. Updates on launch

- Check with backend for newer **question content** and newer **3D pack versions**.
- Download updates when needed.

---

## 9. First-time help

- Short (~30s) gesture tutorial once: rotate, zoom, reset.

---

## 10. Settings (app)

- Language: English now (Hindi, Kannada, Telugu later — when API supports).
- Account info, help/support link.
- Clear cached 3D content (optional but useful).

---

## 11. What backend will provide (for you)

| Need | Backend |
|------|---------|
| Login | Auth API + token |
| Questions / quizzes / progress | REST APIs |
| 3D pack list + download | Manifest + file download URLs |
| Save attempts | Attempt sync API |
| Content version check | Version fields on launch |
| App business settings | From System Settings API (not hard-coded) |

Exact API URLs and payloads will be shared when APIs are ready.

---

## 12. Out of scope for mobile team (for now)

- Admin / Professor panels (web only).
- Creating questions or quizzes.
- Hosting `.glb` master files (CDN / object storage hosts them; backend returns download URLs in the pack manifest).

---

## 13. Device guidance (recommended)

- **Minimum:** Android 10+, about **4 GB RAM**.
- Main risks: download size/storage, and memory when several 3D models are on screen.

---

## 14. Simple flow

```
Open app → Login → Home
    → Pick topic/quiz
    → Download/sync needed 3D files (if new)
    → Question (3D + MCQ) → Feedback → …
    → Score every N questions
    → Answers sync to server when online
```

---

*Questions for backend team: ask when API contract draft is needed (endpoints + sample JSON).*
