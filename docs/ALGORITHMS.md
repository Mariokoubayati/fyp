# Algorithms

Three parts: a rule-based trust score that students can understand, an AI check that can lower a borrowing limit, and a recommender. In all three, **if the AI service is down, the app keeps working on rules**.

## 1. Trust score (rules)

`backend/config/trust.php`, `app/Services/Trust/TrustScoreCalculator.php`

```
score = clamp(500 + repayment + marketplace + vouches, 0, 1000)
```

| Part | Limit | Points |
|---|---|---|
| Repayment (60%) | ±300 | on time +40, late +10, overdue -60, default -150 |
| Marketplace (25%) | ±125 | sale +20, purchase +10, rating (stars - 3) × 10 |
| Vouches (15%) | ±75 | +25 each |

| Tier | Score | Can borrow |
|---|---|---|
| Restricted | under 400, or email not confirmed | $0 |
| Basic | 400 to 699 | $20 |
| Trusted | 700 and up | $100 |

**Example.** Rana repaid 3 loans on time from 3 different lenders (+120), sold a book (+20) rated 5 stars (+20), and has 2 vouches (+50). Score = 500 + 120 + 40 + 50 = **710**, so she is Trusted.

### Rules against cheating

| Rule | Example of what it stops |
|---|---|
| Only 2 rewards from the same partner per part in 90 days | One friend repeating fake loans |
| A loan repaid within 48 hours earns nothing | Lend and repay in a minute |
| Repayment points × min(1, different lenders ÷ 3) | A score built with one partner |
| Vouches count only from confirmed students with 400+; mutual vouches count half | Vouch swapping |
| Circular loans (A→B→A or A→B→C→A) in 90 days hold the tier at Basic | Closed rings |
| Accounts under 14 days cannot be Trusted | Fresh accounts |
| Buyers and raters need a confirmed email | Sales to fake accounts |

Penalties are never reduced. In the test that runs the attack through the real API, the attacker's score drops from 885 (Trusted) to 592 (Basic), while an honest student with 5 lenders reaches 700.

## 2. AI risk check

`ml/unicircle_ml/` (`features.py`, `simulate.py`, `train.py`, `service.py`)

**Question:** if this student borrows this amount now, what is the chance they do not pay back?

1. Laravel sends the student's raw history to Flask.
2. Flask turns it into 19 numbers: on-time rate, number of different lenders, share of loans with the same person, how the amount compares with what they repaid before, mutual vouches, and so on.
3. Gradient boosting returns a probability for each size the rules allow ($20, $100).
4. A size with a risk of **30% or more** is not offered. The model can only lower a limit, never raise it.

Results on students the model never saw:

| Test | Rules (AUC) | AI (AUC) | Cheating rings caught, rules / AI |
|---|---|---|---|
| Same kind of campus | 0.646 | **0.775** | 0% / 99% |
| Harder campus | 0.599 | **0.787** | 0% / 99% |
| A type of cheater it never trained on | 0.646 | **0.755** | 0% / 100% |

AUC: pick one borrower who defaults and one who repays; how often does the method rank them the right way round? 0.5 is guessing, 1 is perfect.

Adding the AI to the rules cuts the money lent to defaulters by 16% (27% on the harder campus), and still allows over 98% of the good requests that the rules allowed.

**Say this openly: the training data is synthetic.** There is no public dataset of loans between students. The generator does not use our trust rules, which avoids testing the model on its own assumptions, but only a pilot with real loans would prove it works on real students. It also does not discover a new kind of fraud by itself: without strategic defaulters in training, it puts only 10% of their final loans in the riskiest fifth (64% when it has seen them).

Full numbers: `ml/reports/RESULTS.md`

## 3. Recommender

`ml/unicircle_ml/recommend.py`, `backend/app/Services/Recommendations/`

Four logistic regression models, one per type. Each gives every open item a score for one student, and the best come first. Logistic regression was chosen because its weights can be read and explained.

| Type | What it looks at most |
|---|---|
| Study groups | your course, classmates already in it, a size that is not too big, the hours you usually study |
| Listings | your course, price compared with similar items, how new it is |
| Events | how many go, your major, your interests, people you study with |
| Projects | your skills, same major as the owner, your interests |

**The chosen item is in the top 3** (a campus the model never saw):

| | Rules | Model |
|---|---|---|
| Study groups | 84.0% | **88.6%** |
| Listings | 49.4% | **54.6%** |
| Events | 28.2% | **46.3%** |
| Projects | 56.2% | **63.5%** |

Full numbers: `ml/reports/RECOMMENDER.md`

## 4. Loan states

`backend/app/Services/Lending/LoanStateMachine.php`

```mermaid
stateDiagram-v2
    [*] --> requested
    requested --> accepted: a lender funds it
    requested --> cancelled
    accepted --> active: both confirm the cash was handed over
    accepted --> cancelled
    active --> repaid: both confirm repayment
    active --> overdue: due date passed (hourly job)
    overdue --> repaid: paid late
    overdue --> defaulted: 14 days late
    defaulted --> repaid
```

Any other move is refused. Limits: $5 to $100 and never above the tier, due within 60 days, at most 2 open loans.
