
<?php

$pageTitle = 'Find Creators Who Actually Want to Work With You';
$pageDescription = 'Get AI-ranked creator matches, mutual interest, and warm introductions. Find the right creators and start conversations without cold DMs.';

require_once __DIR__ . '/includes/header.php';

?>

<!-- HERO SECTION -->
<section class="relative overflow-hidden bg-white">

    <div class="absolute top-0 right-0 w-96 h-96 bg-indigo-100 rounded-full blur-3xl opacity-40 -translate-y-1/2 translate-x-1/3"></div>

    <div class="max-w-7xl mx-auto px-6 lg:px-8 py-20 lg:py-28">

        <div class="grid lg:grid-cols-2 gap-16 items-center">

            <div class="relative z-10">

                <div class="inline-flex items-center gap-2 bg-indigo-50 border border-indigo-100 text-indigo-700 px-4 py-2 rounded-full text-xs font-bold mb-8">

                    <span class="w-2 h-2 bg-green-500 rounded-full"></span>

                    The smarter way to find creator partnerships

                </div>

                <h1 class="text-4xl sm:text-5xl lg:text-6xl font-extrabold tracking-tight leading-tight text-slate-950 mb-7">

                    Find Creators Who Actually Want to

                    <span class="text-indigo-600">Work With You.</span>

                </h1>

                <p class="text-lg text-slate-600 leading-8 max-w-xl mb-9">

                    Get AI-ranked creator matches, mutual interest, and warm introductions. Find the right creators and start conversations without cold DMs, endless searching, or spreadsheets.

                </p>

                <div class="flex flex-col sm:flex-row gap-4">

                    <a href="/collabtower-app/auth/register.php"
                       class="inline-flex justify-center items-center gap-3 bg-indigo-600 hover:bg-indigo-700 text-white px-8 py-4 rounded-full font-bold shadow-xl shadow-indigo-600/20 transition">

                        Start matching

                        <i class="fas fa-arrow-right"></i>

                    </a>

                    <a href="#how-it-works"
                       class="inline-flex justify-center items-center gap-3 border border-slate-200 hover:border-indigo-300 text-slate-800 px-8 py-4 rounded-full font-bold transition">

                        See how it works

                        <i class="fas fa-play-circle"></i>

                    </a>

                </div>

                <div class="flex flex-wrap gap-x-6 gap-y-3 mt-8 text-sm text-slate-500">

                    <span><i class="fas fa-check-circle text-green-500 mr-2"></i>Mutual interest first</span>

                    <span><i class="fas fa-check-circle text-green-500 mr-2"></i>Warm intros, not cold DMs</span>

                    <span><i class="fas fa-check-circle text-green-500 mr-2"></i>Built for startups</span>

                </div>

            </div>


            <!-- MATCHING INTERFACE PREVIEW -->
            <div class="relative">

                <div class="absolute inset-0 bg-indigo-100 rounded-full blur-3xl opacity-50"></div>

                <div class="relative bg-white border border-slate-200 rounded-3xl shadow-2xl p-5 sm:p-7">

                    <div class="flex items-center justify-between mb-7">

                        <div>

                            <p class="text-xs text-slate-400 font-semibold uppercase tracking-wider">Collab Tower</p>

                            <h3 class="text-xl font-extrabold text-slate-900 mt-1">Your matches</h3>

                        </div>

                        <span class="bg-green-50 text-green-700 px-3 py-2 rounded-full text-xs font-bold">

                            <i class="fas fa-circle text-green-500 text-[7px] mr-1"></i>

                            Live preview

                        </span>

                    </div>


                    <div class="bg-slate-50 border border-slate-100 rounded-2xl p-5 mb-4">

                        <div class="flex justify-between items-center mb-5">

                            <div class="flex items-center gap-3">

                                <div class="w-12 h-12 bg-purple-100 text-purple-700 rounded-xl flex items-center justify-center text-xl">

                                    <i class="fas fa-user"></i>

                                </div>

                                <div>

                                    <h4 class="font-bold text-slate-900">Creator Match</h4>

                                    <p class="text-xs text-slate-500">Lifestyle · Instagram</p>

                                </div>

                            </div>

                            <div class="text-right">

                                <p class="text-2xl font-extrabold text-green-600">94%</p>

                                <p class="text-xs text-slate-400">Fit score</p>

                            </div>

                        </div>

                        <div class="grid grid-cols-3 gap-3 mb-5">

                            <div class="bg-white rounded-xl p-3">

                                <p class="text-xs text-slate-400">Brand fit</p>

                                <p class="font-bold text-slate-800 text-sm mt-1">Excellent</p>

                            </div>

                            <div class="bg-white rounded-xl p-3">

                                <p class="text-xs text-slate-400">Audience</p>

                                <p class="font-bold text-slate-800 text-sm mt-1">Aligned</p>

                            </div>

                            <div class="bg-white rounded-xl p-3">

                                <p class="text-xs text-slate-400">Reach</p>

                                <p class="font-bold text-slate-800 text-sm mt-1">Strong</p>

                            </div>

                        </div>

                        <div class="w-full bg-slate-200 rounded-full h-2">

                            <div class="bg-green-500 h-2 rounded-full" style="width:94%"></div>

                        </div>

                        <p class="text-xs text-slate-400 mt-2">AI-ranked compatibility preview</p>

                    </div>


                    <div class="bg-indigo-50 border border-indigo-100 rounded-2xl p-5">

                        <div class="flex items-center justify-between mb-3">

                            <span class="text-sm font-bold text-indigo-950">

                                <i class="fas fa-handshake mr-2 text-indigo-600"></i>

                                Mutual match

                            </span>

                            <span class="text-xs font-bold bg-green-100 text-green-700 px-3 py-1 rounded-full">

                                Both said yes

                            </span>

                        </div>

                        <p class="text-sm text-indigo-900 mb-4">

                            Both sides are interested. It's time to start a conversation.

                        </p>

                        <div class="flex items-center justify-between">

                            <span class="text-xs font-semibold text-indigo-700">

                                <i class="fas fa-envelope mr-2"></i>Warm introduction

                            </span>

                            <span class="text-xs font-bold text-indigo-700">Ready to talk</span>

                        </div>

                    </div>


                    <div class="absolute -bottom-6 -left-5 hidden sm:block bg-white shadow-xl border border-slate-100 rounded-2xl p-4">

                        <div class="flex items-center gap-3">

                            <div class="w-10 h-10 bg-green-100 rounded-full flex items-center justify-center text-green-600">

                                <i class="fas fa-envelope"></i>

                            </div>

                            <div>

                                <p class="font-bold text-sm text-slate-900">Private email thread</p>

                                <p class="text-xs text-slate-500">Start in minutes</p>

                            </div>

                        </div>

                    </div>

                </div>

            </div>

        </div>

    </div>

</section>


<!-- AS SEEN ON -->
<section class="border-y border-slate-100 bg-slate-50 py-10">

    <div class="max-w-7xl mx-auto px-6 lg:px-8">

        <p class="text-center text-xs font-bold uppercase tracking-widest text-slate-400 mb-7">

            Built for the startup ecosystem

        </p>

        <div class="flex flex-wrap justify-center items-center gap-10 sm:gap-16 text-xl font-extrabold text-slate-400">

            <span><i class="fab fa-hacker-news text-orange-500 mr-2"></i>Hacker News</span>

            <span><i class="fab fa-product-hunt text-orange-500 mr-2"></i>Product Hunt</span>

            <span><i class="fab fa-x-twitter mr-2"></i>X</span>

            <span><i class="fab fa-reddit-alien text-orange-500 mr-2"></i>Reddit</span>

        </div>

    </div>

</section>


<!-- PRICING HIGHLIGHTS -->
<section class="py-16 bg-white">

    <div class="max-w-7xl mx-auto px-6 lg:px-8">

        <div class="grid md:grid-cols-3 gap-6">

            <div class="border border-slate-200 rounded-2xl p-7">

                <p class="text-sm text-slate-500 font-semibold mb-3">Paid beta</p>

                <h3 class="text-3xl font-extrabold text-slate-950">$49<span class="text-sm text-slate-400 font-medium">/mo</span></h3>

                <p class="text-sm text-slate-500 mt-2">Matching access for startups</p>

            </div>

            <div class="border border-slate-200 rounded-2xl p-7">

                <p class="text-sm text-slate-500 font-semibold mb-3">Free tools</p>

                <h3 class="text-3xl font-extrabold text-slate-950">$0</h3>

                <p class="text-sm text-slate-500 mt-2">Free tools for campaign planning</p>

            </div>

            <div class="border border-indigo-200 bg-indigo-50 rounded-2xl p-7">

                <p class="text-sm text-indigo-700 font-semibold mb-3">Lifetime founding option</p>

                <h3 class="text-3xl font-extrabold text-indigo-950">$499</h3>

                <p class="text-sm text-indigo-700 mt-2">One-time payment for permanent access</p>

            </div>

        </div>

    </div>

</section>


<!-- THE PROBLEM -->
<section id="why-collabtower" class="py-24 bg-slate-50">

    <div class="max-w-7xl mx-auto px-6 lg:px-8">

        <div class="max-w-3xl mb-14">

            <span class="text-indigo-600 font-bold text-sm uppercase tracking-widest">The Problem</span>

            <h2 class="text-3xl sm:text-4xl font-extrabold text-slate-950 mt-4 mb-5">

                Cold outreach is a bad default for creator partnerships.

            </h2>

            <p class="text-lg text-slate-600 leading-8">

                Startups need signal before they spend hours pitching. Collab Tower puts mutual interest before the inbox.

            </p>

        </div>


        <div class="grid md:grid-cols-3 gap-8">

            <div class="bg-white border border-slate-200 rounded-2xl p-8">

                <div class="w-12 h-12 bg-red-50 text-red-500 rounded-xl flex items-center justify-center text-xl mb-6">

                    <i class="fas fa-clock"></i>

                </div>

                <h3 class="text-xl font-bold text-slate-900 mb-4">Creator search eats the week</h3>

                <p class="text-slate-600 text-sm leading-7">

                    Startup teams lose momentum bouncing between databases, DMs, spreadsheets, and manual fit checks before a single reply arrives.

                </p>

            </div>


            <div class="bg-white border border-slate-200 rounded-2xl p-8">

                <div class="w-12 h-12 bg-orange-50 text-orange-500 rounded-xl flex items-center justify-center text-xl mb-6">

                    <i class="fas fa-paper-plane"></i>

                </div>

                <h3 class="text-xl font-bold text-slate-900 mb-4">Cold outreach starts cold</h3>

                <p class="text-slate-600 text-sm leading-7">

                    Even a good campaign brief can get ignored when the creator has not shown interest in your brand first.

                </p>

            </div>


            <div class="bg-white border border-slate-200 rounded-2xl p-8">

                <div class="w-12 h-12 bg-indigo-50 text-indigo-600 rounded-xl flex items-center justify-center text-xl mb-6">

                    <i class="fas fa-layer-group"></i>

                </div>

                <h3 class="text-xl font-bold text-slate-900 mb-4">Marketplaces bury the signal</h3>

                <p class="text-slate-600 text-sm leading-7">

                    More profiles do not mean better matches. Collab Tower narrows the surface to creators who can actually become warm intros.

                </p>

            </div>

        </div>

    </div>

</section>


<!-- HOW IT WORKS -->
<section id="how-it-works" class="py-24 bg-white">

    <div class="max-w-7xl mx-auto px-6 lg:px-8">

        <div class="text-center max-w-2xl mx-auto mb-16">

            <span class="text-indigo-600 font-bold text-sm uppercase tracking-widest">How It Works</span>

            <h2 class="text-3xl sm:text-4xl font-extrabold text-slate-950 mt-4 mb-5">

                Three quiet steps to a warm intro.

            </h2>

            <p class="text-slate-600 leading-7">

                Less searching, less pitching, and less context switching. The workflow stays deliberately small.

            </p>

        </div>


        <div class="grid md:grid-cols-3 gap-10">

            <div class="relative">

                <span class="text-6xl font-extrabold text-indigo-100">01</span>

                <div class="w-14 h-14 bg-indigo-600 rounded-2xl text-white flex items-center justify-center text-xl my-6">

                    <i class="fas fa-user-edit"></i>

                </div>

                <h3 class="text-xl font-bold text-slate-950 mb-3">Build your profile</h3>

                <p class="text-slate-600 text-sm leading-7">

                    Tell us your brand niche, target audience, and what you are looking for in a creator. Takes 5 minutes.

                </p>

            </div>


            <div>

                <span class="text-6xl font-extrabold text-indigo-100">02</span>

                <div class="w-14 h-14 bg-indigo-600 rounded-2xl text-white flex items-center justify-center text-xl my-6">

                    <i class="fas fa-chart-line"></i>

                </div>

                <h3 class="text-xl font-bold text-slate-950 mb-3">Review AI-ranked matches</h3>

                <p class="text-slate-600 text-sm leading-7">

                    See creators ranked by fit score, filtered by niche, audience, and engagement. No spreadsheets, no endless filtering.

                </p>

            </div>


            <div>

                <span class="text-6xl font-extrabold text-indigo-100">03</span>

                <div class="w-14 h-14 bg-indigo-600 rounded-2xl text-white flex items-center justify-center text-xl my-6">

                    <i class="fas fa-handshake"></i>

                </div>

                <h3 class="text-xl font-bold text-slate-950 mb-3">Match and talk</h3>

                <p class="text-slate-600 text-sm leading-7">

                    When both sides show interest, you each get a private email thread. Start talking in minutes.

                </p>

            </div>

        </div>

    </div>

</section>


<!-- CREATOR STRATEGY -->
<section class="py-24 bg-slate-950 text-white">

    <div class="max-w-7xl mx-auto px-6 lg:px-8">

        <div class="grid lg:grid-cols-2 gap-14 items-center">

            <div>

                <span class="text-indigo-400 font-bold text-sm uppercase tracking-widest">Creator Strategy</span>

                <h2 class="text-3xl sm:text-4xl font-extrabold mt-5 mb-6">

                    Explore the paths around creator matching.

                </h2>

                <p class="text-slate-400 leading-8 mb-8">

                    Compare Collab Tower with marketplaces, agencies, and spreadsheet workflows, then dig into the startup use cases that match your next campaign.

                </p>

                <a href="/collabtower-app/resources.php" class="inline-flex items-center gap-3 bg-indigo-600 hover:bg-indigo-700 px-7 py-4 rounded-full font-bold transition">

                    Explore resources

                    <i class="fas fa-arrow-right"></i>

                </a>

            </div>


            <div class="grid grid-cols-2 gap-4">

                <?php

                $strategies = [
                    'For Startups',
                    'Influencer Discovery',
                    'Marketplace Alternatives',
                    'Find Influencers Fast'
                ];

                foreach ($strategies as $index => $strategy):

                ?>

                    <a href="/collabtower-app/resources.php"
                       class="border border-slate-800 hover:border-indigo-500 bg-slate-900 rounded-2xl p-6 transition">

                        <span class="text-indigo-400 font-bold text-sm">0<?= $index + 1 ?></span>

                        <h3 class="font-bold mt-5 leading-6"><?= e($strategy) ?></h3>

                        <i class="fas fa-arrow-right text-slate-500 mt-5"></i>

                    </a>

                <?php endforeach; ?>

            </div>

        </div>

    </div>

</section>


<!-- WHY IT WORKS -->
<section class="py-24 bg-white">

    <div class="max-w-7xl mx-auto px-6 lg:px-8">

        <div class="max-w-2xl mb-14">

            <span class="text-indigo-600 font-bold text-sm uppercase tracking-widest">Why It Works</span>

            <h2 class="text-3xl sm:text-4xl font-extrabold text-slate-950 mt-4 mb-5">

                Fewer surfaces. Better signal.

            </h2>

            <p class="text-slate-600 leading-8">

                Collab Tower is designed around intent, not endless browsing.

            </p>

        </div>


        <div class="grid md:grid-cols-2 gap-10">

            <div class="flex gap-5">

                <div class="w-12 h-12 shrink-0 bg-indigo-50 text-indigo-600 rounded-xl flex items-center justify-center">

                    <i class="fas fa-ranking-star text-lg"></i>

                </div>

                <div>

                    <h3 class="font-bold text-lg text-slate-900 mb-3">See AI-ranked matches, not a database</h3>

                    <p class="text-sm text-slate-600 leading-7">

                        Every creator is scored against your brand fit, so the top of your list is the most relevant, not just the newest signup.

                    </p>

                </div>

            </div>


            <div class="flex gap-5">

                <div class="w-12 h-12 shrink-0 bg-green-50 text-green-600 rounded-xl flex items-center justify-center">

                    <i class="fas fa-heart text-lg"></i>

                </div>

                <div>

                    <h3 class="font-bold text-lg text-slate-900 mb-3">Only talk when interest is mutual</h3>

                    <p class="text-sm text-slate-600 leading-7">

                        No awkward cold pitches. No spam. Just warm intros with creators who already said yes.

                    </p>

                </div>

            </div>


            <div class="flex gap-5">

                <div class="w-12 h-12 shrink-0 bg-blue-50 text-blue-600 rounded-xl flex items-center justify-center">

                    <i class="fas fa-comments text-lg"></i>

                </div>

                <div>

                    <h3 class="font-bold text-lg text-slate-900 mb-3">Start conversations in minutes</h3>

                    <p class="text-sm text-slate-600 leading-7">

                        Once you match, both sides get a private email thread so the deal can move immediately.

                    </p>

                </div>

            </div>


            <div class="flex gap-5">

                <div class="w-12 h-12 shrink-0 bg-purple-50 text-purple-600 rounded-xl flex items-center justify-center">

                    <i class="fas fa-rocket text-lg"></i>

                </div>

                <div>

                    <h3 class="font-bold text-lg text-slate-900 mb-3">Launch in 48 hours</h3>

                    <p class="text-sm text-slate-600 leading-7">

                        From signup to first creator conversation in under two days. Most startup teams are live before the week is out.

                    </p>

                </div>

            </div>

        </div>

    </div>

</section>


<!-- TRUST -->
<section class="py-24 bg-slate-50">

    <div class="max-w-7xl mx-auto px-6 lg:px-8">

        <div class="text-center max-w-2xl mx-auto mb-14">

            <span class="text-indigo-600 font-bold text-sm uppercase tracking-widest">Trust</span>

            <h2 class="text-3xl sm:text-4xl font-extrabold text-slate-950 mt-4 mb-5">

                Honest proof for an early network.

            </h2>

            <p class="text-slate-600 leading-7">

                Collab Tower is in beta, so the trust story is transparency, not inflated logos.

            </p>

        </div>


        <div class="grid md:grid-cols-3 gap-8">

            <div class="bg-white p-8 rounded-2xl border border-slate-200">

                <span class="text-indigo-600 text-sm font-extrabold">01</span>

                <h3 class="text-xl font-bold mt-5 mb-4">Founder-led beta</h3>

                <p class="text-sm text-slate-600 leading-7">

                    Early members are close to the product roadmap, so feedback turns into practical workflow improvements quickly.

                </p>

            </div>


            <div class="bg-white p-8 rounded-2xl border border-slate-200">

                <span class="text-indigo-600 text-sm font-extrabold">02</span>

                <h3 class="text-xl font-bold mt-5 mb-4">No fake proof</h3>

                <p class="text-sm text-slate-600 leading-7">

                    The network is early, and the promise is simple: transparent beta access, honest expectations, and no inflated marketplace claims.

                </p>

            </div>


            <div class="bg-white p-8 rounded-2xl border border-slate-200">

                <span class="text-indigo-600 text-sm font-extrabold">03</span>

                <h3 class="text-xl font-bold mt-5 mb-4">Built for warm intros</h3>

                <p class="text-sm text-slate-600 leading-7">

                    Every interaction is designed around mutual intent before outreach, so creators and startups enter the conversation with context.

                </p>

            </div>

        </div>

    </div>

</section>


<!-- USE CASES -->
<section class="py-24 bg-white">

    <div class="max-w-7xl mx-auto px-6 lg:px-8">

        <div class="max-w-2xl mb-14">

            <span class="text-indigo-600 font-bold text-sm uppercase tracking-widest">Use Cases</span>

            <h2 class="text-3xl sm:text-4xl font-extrabold text-slate-950 mt-4 mb-5">

                Use it when the next creator conversation matters.

            </h2>

            <p class="text-slate-600 leading-7">

                Collab Tower is built for focused creator partnership workflows, not passive database browsing.

            </p>

        </div>


        <div class="grid md:grid-cols-3 gap-8">

            <div class="border border-slate-200 rounded-2xl p-8">

                <i class="fas fa-box-open text-2xl text-indigo-600 mb-6"></i>

                <h3 class="font-bold text-xl mb-4">Find creators for a product launch</h3>

                <p class="text-sm text-slate-600 leading-7">

                    Line up creators who fit your audience before launch week, then start conversations only after both sides show interest.

                </p>

            </div>


            <div class="border border-slate-200 rounded-2xl p-8">

                <i class="fas fa-users text-2xl text-indigo-600 mb-6"></i>

                <h3 class="font-bold text-xl mb-4">Build a small creator bench</h3>

                <p class="text-sm text-slate-600 leading-7">

                    Use AI matching to discover repeat-fit creators across niches, platforms, and campaign goals without maintaining a giant spreadsheet.

                </p>

            </div>


            <div class="border border-slate-200 rounded-2xl p-8">

                <i class="fas fa-envelope-open-text text-2xl text-indigo-600 mb-6"></i>

                <h3 class="font-bold text-xl mb-4">Replace manual DM outreach</h3>

                <p class="text-sm text-slate-600 leading-7">

                    Move from cold pitches to private email intros that begin after a mutual match, so follow-up starts warmer.

                </p>

            </div>

        </div>

    </div>

</section>


<!-- PRICING -->
<section id="pricing" class="py-24 bg-slate-50">

    <div class="max-w-7xl mx-auto px-6 lg:px-8">

        <div class="text-center max-w-2xl mx-auto mb-16">

            <span class="text-indigo-600 font-bold text-sm uppercase tracking-widest">Pricing</span>

            <h2 class="text-3xl sm:text-4xl font-extrabold text-slate-950 mt-4 mb-5">

                Simple plans for early teams.

            </h2>

            <p class="text-slate-600 leading-7">

                Founding member pricing is locked in for life when you join now.

            </p>

        </div>


        <div class="grid lg:grid-cols-3 gap-8 items-stretch">


            <!-- ELITE -->
            <div class="bg-white border border-slate-200 rounded-3xl p-8">

                <span class="text-sm font-bold text-indigo-600">Elite</span>

                <h3 class="text-2xl font-extrabold text-slate-950 mt-3">Best for startups</h3>

                <div class="mt-7 mb-2">

                    <span class="text-5xl font-extrabold text-slate-950">$49</span>

                    <span class="text-slate-500">/month</span>

                </div>

                <p class="text-sm text-slate-500 mb-8">

                    The default plan for teams ready to run creator outreach weekly.

                </p>

                <a href="/collabtower-app/auth/register.php?plan=elite"
                   class="block text-center border border-indigo-600 text-indigo-600 hover:bg-indigo-50 py-4 rounded-full font-bold transition mb-8">

                    Go Elite

                </a>

                <ul class="space-y-4 text-sm text-slate-600">

                    <li><i class="fas fa-check text-green-500 mr-3"></i>Match with creators without monthly limits</li>

                    <li><i class="fas fa-check text-green-500 mr-3"></i>Advanced filters by niche, reach, and platform</li>

                    <li><i class="fas fa-check text-green-500 mr-3"></i>Verified creator badge</li>

                    <li><i class="fas fa-check text-green-500 mr-3"></i>Priority match queue placement</li>

                    <li><i class="fas fa-check text-green-500 mr-3"></i>Priority support under 4 hours</li>

                    <li><i class="fas fa-check text-green-500 mr-3"></i>Cancel anytime</li>

                </ul>

            </div>


            <!-- LIFETIME -->
            <div class="relative bg-slate-950 text-white rounded-3xl p-8 shadow-2xl shadow-indigo-900/20 lg:-translate-y-3">

                <div class="absolute top-0 right-8 -translate-y-1/2 bg-indigo-600 text-white text-xs font-bold px-4 py-2 rounded-full">

                    BEST VALUE

                </div>

                <span class="text-sm font-bold text-indigo-400">Lifetime</span>

                <h3 class="text-2xl font-extrabold mt-3">Founding member</h3>

                <div class="mt-7 mb-2">

                    <span class="text-5xl font-extrabold">$499</span>

                </div>

                <p class="text-sm text-slate-400 mb-8">

                    Best for founders who want permanent access while the network grows.

                </p>

                <a href="/collabtower-app/auth/register.php?plan=lifetime"
                   class="block text-center bg-indigo-600 hover:bg-indigo-700 text-white py-4 rounded-full font-bold transition mb-8">

                    Get Lifetime Access

                </a>

                <ul class="space-y-4 text-sm text-slate-300">

                    <li><i class="fas fa-check text-green-400 mr-3"></i>Everything in Elite</li>

                    <li><i class="fas fa-check text-green-400 mr-3"></i>Zero monthly fees forever</li>

                    <li><i class="fas fa-check text-green-400 mr-3"></i>First access to new matching features</li>

                    <li><i class="fas fa-check text-green-400 mr-3"></i>Founding member badge</li>

                    <li><i class="fas fa-check text-green-400 mr-3"></i>Dedicated onboarding call</li>

                </ul>

            </div>


            <!-- FREE TOOLS -->
            <div class="bg-white border border-slate-200 rounded-3xl p-8">

                <span class="text-sm font-bold text-indigo-600">Free Tools</span>

                <h3 class="text-2xl font-extrabold text-slate-950 mt-3">Start for free</h3>

                <div class="mt-7 mb-2">

                    <span class="text-5xl font-extrabold text-slate-950">$0</span>

                </div>

                <p class="text-sm text-slate-500 mb-8">

                    Best for planning campaigns before you upgrade to matching access.

                </p>

                <a href="/collabtower-app/free-tools.php"
                   class="block text-center border border-indigo-600 text-indigo-600 hover:bg-indigo-50 py-4 rounded-full font-bold transition mb-8">

                    Explore Free Tools

                </a>

                <ul class="space-y-4 text-sm text-slate-600">

                    <li><i class="fas fa-check text-green-500 mr-3"></i>Engagement calculators</li>

                    <li><i class="fas fa-check text-green-500 mr-3"></i>Campaign budget estimates</li>

                    <li><i class="fas fa-check text-green-500 mr-3"></i>Hashtag ideas</li>

                    <li><i class="fas fa-check text-green-500 mr-3"></i>Content ideas</li>

                    <li><i class="fas fa-check text-green-500 mr-3"></i>No checkout required</li>

                </ul>

            </div>

        </div>

    </div>

</section>


<!-- FAQ -->
<section class="py-24 bg-white">

    <div class="max-w-3xl mx-auto px-6">

        <div class="text-center mb-14">

            <span class="text-indigo-600 font-bold text-sm uppercase tracking-widest">FAQ</span>

            <h2 class="text-3xl sm:text-4xl font-extrabold text-slate-950 mt-4">

                Questions before you get started?

            </h2>

        </div>


        <div class="space-y-4">

            <?php

            $faqs = [

                [
                    'Is Collab Tower a marketplace?',
                    'Collab Tower is an intent-based matching platform. Instead of browsing endless creator listings, startups discover relevant creators and connect when both parties express interest.'
                ],

                [
                    'How does the AI scoring work?',
                    'Our matching approach evaluates compatibility using factors such as brand niche, target audience, platform, reach, engagement, and campaign goals.'
                ],

                [
                    'How does the conversation start?',
                    'A conversation starts after both the startup and creator express interest. The mutual match unlocks a private introduction.'
                ],

                [
                    'How long until I get my first match?',
                    'Timing depends on your profile, campaign requirements, and the available creator network. We aim to help members get started quickly.'
                ],

                [
                    'Can I cancel anytime?',
                    'Yes. The monthly Elite subscription can be cancelled anytime. Lifetime access is a one-time purchase.'
                ]

            ];

            foreach ($faqs as $index => $faq):

            ?>

                <details class="group border border-slate-200 rounded-2xl p-6">

                    <summary class="flex items-center justify-between gap-4 cursor-pointer list-none font-bold text-slate-900">

                        <span>

                            <span class="text-indigo-600 mr-3">0<?= $index + 1 ?></span>

                            <?= e($faq[0]) ?>

                        </span>

                        <i class="fas fa-plus text-indigo-600 text-sm transition group-open:rotate-45"></i>

                    </summary>

                    <p class="text-sm text-slate-600 leading-7 mt-5 pl-10">

                        <?= e($faq[1]) ?>

                    </p>

                </details>

            <?php endforeach; ?>

        </div>

    </div>

</section>


<!-- FINAL CTA -->
<section class="py-24 bg-indigo-600">

    <div class="max-w-4xl mx-auto px-6 text-center">

        <span class="text-indigo-200 text-sm font-bold uppercase tracking-widest">

            Founding member pricing

        </span>

        <h2 class="text-3xl sm:text-5xl font-extrabold text-white mt-5 mb-6">

            Be part of building this.

        </h2>

        <p class="text-indigo-100 text-lg leading-8 max-w-2xl mx-auto mb-10">

            The founders who join now help shape where this goes, and keep founding member pricing for life.

        </p>

        <a href="/collabtower-app/auth/register.php"
           class="inline-flex items-center gap-3 bg-white hover:bg-indigo-50 text-indigo-700 px-9 py-4 rounded-full font-extrabold transition shadow-xl">

            Start matching

            <i class="fas fa-arrow-right"></i>

        </a>

        <div class="flex flex-wrap justify-center gap-6 mt-9 text-sm text-indigo-100">

            <span><i class="fas fa-check mr-2"></i>Full access from day one</span>

            <span><i class="fas fa-check mr-2"></i>No contracts</span>

            <span><i class="fas fa-check mr-2"></i>Cancel anytime</span>

        </div>

    </div>

</section>


<?php require_once __DIR__ . '/includes/footer.php'; ?>
