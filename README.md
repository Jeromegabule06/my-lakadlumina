# Activity #2: Your First Push to dev

**Deadline:** Wednesday, November 11, 11:59 PM · **Individual** · **20 points**


## My system: <LakadLumina: Step Challenge Log>

**Developer:** <Jerome Gabule > (<BSIT-3A>)

### The problem in my own words
2 to 4 sentences: who has the problem, what goes wrong today, and what your system will fix.

The Organizers have difficulty tracking the steps of participants because they send screenshots through group chats. Counting the steps manually takes time and can cause mistakes.The LakadLumina will make it easier for participants to record their daily steps and for the organizers to check the rankings.

### Roles
| Role | What they can do |
| --- | --- |
|  Organizer|Create and manage challenges, participants, and step records |
|  Participant| Join challenges, add daily steps, and view rankings. |

### Resources (my database tables)
| Resource | Fields |
| --- | --- |
| Challenges
challenge_id, challenge_name, start_date, end_date

| Participants
participant_id, full_name, email, password, role

| Daily Logs
log_id, participant_id, challenge_id, log_date, step_count

### Key feature
1 to 2 sentences: what the system computes or blocks, and why it has to be checked in PHP, not only in React.

The system will automatically add the steps of each participant and show their ranking. PHP will check the records to make sure participants cannot submit duplicate logs or enter steps outside the challenge dates.

### Rules (who can do what)
Only organizers can create and manage challenges.

Organizers can remove suspicious step records.

Participants can add and edit only their own step records.

Participants can only record steps during the challenge dates.

Each participant can submit only one log per day for each challenge.
```

Save it (**Ctrl+S**, or **Cmd+S** on a Mac).

### 5. Commit and push to dev

```
git add README.md
git commit -m "Activity 2: system requirements"
git push
```

The last line should end with `dev -> dev`.

### 6. Check it on GitHub

Open this repository on github.com, click the branch menu (it says **main**) and choose **dev**.
You should see your README, and your commit with **your** username. If it's on `dev`, you're done.

## Rules

- **Clone it.** Editing on the GitHub website doesn't count.
- **Push to `dev` only.** `main` is protected; GitHub will refuse it.
- **Use your own GitHub account.** I check whose username is on the commit.
- **Don't delete or rename** PROJECT.md or this file.
- **Your own words.** Copying PROJECT.md word for word, or a classmate's README, gets no credit for that part.

## How it's graded (20 points)

| Criterion | Points |
| --- | --- |
| README.md committed on `dev`, from your own account, by Nov 11, 11:59 PM | 6 |
| Problem in your own words | 3 |
| Roles: at least 2, each with what they can do | 3 |
| Resources: at least 3, each with its fields | 4 |
| Key feature, and why it's checked in PHP | 2 |
| Rules: at least 3 "who can do what" | 2 |

## If something goes wrong

| You see | Do this |
| --- | --- |
| `Repository not found` or `403` when cloning | Accept the invitation first. If you did, Git is signed in to another GitHub account: sign out (Windows: Credential Manager → remove github.com) and clone again. |
| `Cannot find path 'C:\xampp\htdocs'` | XAMPP isn't installed, or it's in another folder. Install XAMPP, or `cd` to the htdocs folder where your XAMPP is. |
| `error: pathspec 'dev' did not match` | Run `git fetch`, then `git checkout dev` again. |
| `Author identity unknown` | Do step 1, then commit again. |
| `nothing to commit` | README.md isn't saved, or it's in the wrong folder. Save it next to PROJECT.md, then `git add` and commit again. |
| A README.md is already there before you create one | You're on `main`. Run `git checkout dev`; it disappears, then create yours. |
| `rejected ... main` or `protected branch` | You're on `main`. Run `git checkout dev`, then push. |
| `rejected ... fetch first` | Run `git pull`, then `git push` again. |
| Your commit shows a name with no profile picture | Your Git email isn't your GitHub email. Fix step 1; your next commit will show correctly. |

Still stuck? Send me a screenshot of the full terminal message, not just the last line.
