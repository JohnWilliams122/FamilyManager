# Move Family Manager to GitHub

Use a private repository unless public release has been deliberately approved.

## Create the repository

1. Create a new GitHub repository such as `family-manager`.
2. Choose **Private**.
3. Do not initialise it with a README, `.gitignore` or licence; this package already includes them.

## Push the source

Unzip the package on a trusted computer, open a terminal in the repository folder, then run:

```bash
git init
git add .
git commit -m "Initial Family Manager v3.1 source"
git branch -M main
git remote add origin https://github.com/YOUR-ACCOUNT/family-manager.git
git push -u origin main
```

Replace `YOUR-ACCOUNT` with the GitHub username or organisation.

## Check for secrets first

```bash
git status --short
git ls-files storage/config.php
```

The second command must print nothing. Never add `storage/config.php`, database exports, private ICS addresses, real passwords or logs containing family details.

## Future work

Use a branch for each change:

```bash
git switch -c feature/short-description
# edit and test
git add .
git commit -m "Describe the change"
git push -u origin feature/short-description
```

Merge only after the PHP syntax workflow passes and the change has been tested away from production where possible.
